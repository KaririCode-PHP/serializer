<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core\Encoder;

use KaririCode\Serializer\Contract\Encoder;
use KaririCode\Serializer\Contract\SerializationContext;
use KaririCode\Serializer\Core\CsvReader;
use KaririCode\Serializer\Core\ScalarText;
use KaririCode\Serializer\Exception\InvalidFormatException;
use KaririCode\Serializer\Exception\MalformedPayloadException;
use KaririCode\Serializer\Exception\UnencodableDataException;

// ── Encoder: CsvEncoder ──────────────────────────────────────────────
// CSV per RFC 4180: one record per row, a header from the first.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes a list of records as CSV and reads it back. With 'header' (the
 * default) the first record's keys become the header row and every
 * record must have the same keys, written in the header's order;
 * without, every record must have the first one's width. A field is
 * quoted only when it holds the separator, the enclosure or a line
 * break, with the enclosure doubled, or when it is empty and alone in
 * its record; records end with CRLF unless
 * 'line_break' is "\n". Fields hold scalars: a nested array is refused,
 * not written as "Array". Reading follows RFC 4180 in one pass (quoted
 * line breaks included); with 'header', repeated names or a record of
 * another width are malformed, never padded or cut.
 *
 * Preconditions: 'separator' and 'enclosure' (',' and '"' unless set) are
 * different single bytes, neither a line break; 'escape_formulas'
 * prefixes ' to string fields that start with =, +, -, @, tab, CR or
 * NUL, for files opened in spreadsheets; 'bom' writes a UTF-8 byte order
 * mark first. A byte order mark is always dropped on reading, and blank
 * lines are skipped.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\Encoder\CsvEncoder;
 * use KaririCode\Serializer\Core\FormatContext;
 * $encoder = new CsvEncoder();
 * $context = new FormatContext('csv');
 * $payload = $encoder->encode([['id' => 1, 'note' => 'a, b']], $context);
 * assert($encoder->decode($payload, $context) === [['id' => '1', 'note' => 'a, b']]);
 * ```
 *
 * References: RFC 4180; OWASP CSV Injection; OWASP ASVS 5.0 V1.2.10; ADR-008; SPEC-002 §3.
 *
 * @api
 */
final readonly class CsvEncoder implements Encoder
{
    private const string FORMULA_STARTS = "=+-@\t\r\0";

    #[\Override]
    public function format(): string
    {
        return 'csv';
    }

    #[\Override]
    public function encode(array $data, SerializationContext $context): string
    {
        [$separator, $enclosure] = self::characters($context);
        $lineBreak = self::lineBreak($context);
        $escapeFormulas = $context->boolParameter('escape_formulas', false);
        $bom = $context->boolParameter('bom', false) ? "\u{FEFF}" : '';
        $rows = self::rows(data: $data, header: $context->boolParameter('header', true), format: $context->format);
        $offset = count($rows) - count($data);
        $lines = '';

        foreach ($rows as $index => $row) {
            $fields = [];

            /** @var mixed $field Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
            foreach ($row as $key => $field) {
                $fields[] = self::field(value: $field, path: ($index - $offset) . '.' . $key, context: $context, quoting: [$separator, $enclosure, $escapeFormulas]);
            }

            // An empty field alone in its record would be a blank line, which reading skips.
            $lines .= ($fields === [''] ? $enclosure . $enclosure : implode($separator, $fields)) . $lineBreak;
        }

        return $lines === '' ? '' : $bom . $lines;
    }

    #[\Override]
    public function decode(string $payload, SerializationContext $context): array
    {
        [$separator, $enclosure] = self::characters($context);
        $records = CsvReader::records(csv: $payload, separator: $separator, enclosure: $enclosure, format: $context->format);

        return $context->boolParameter('header', true) ? self::named(records: $records, format: $context->format) : $records;
    }

    /**
     * @return array{string, string} the separator and the enclosure
     */
    private static function characters(SerializationContext $context): array
    {
        $separator = self::character(context: $context, name: 'separator', default: ',');
        $enclosure = self::character(context: $context, name: 'enclosure', default: '"');

        return $separator !== $enclosure
            ? [$separator, $enclosure]
            : throw InvalidFormatException::enclosureSameAsSeparator($context->format);
    }

    private static function character(SerializationContext $context, string $name, string $default): string
    {
        $character = $context->stringParameter($name, $default);

        return strlen($character) === 1 && $character !== "\r" && $character !== "\n"
            ? $character
            : throw InvalidFormatException::csvCharacterInvalid(format: $context->format, parameter: $name);
    }

    private static function lineBreak(SerializationContext $context): string
    {
        $lineBreak = $context->stringParameter('line_break', "\r\n");

        return $lineBreak === "\r\n" || $lineBreak === "\n"
            ? $lineBreak
            : throw InvalidFormatException::lineBreakInvalid($context->format);
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return list<array<array-key, mixed>> the rows to write, the header first
     */
    private static function rows(array $data, bool $header, string $format): array
    {
        if (!array_is_list($data)) {
            throw UnencodableDataException::csvRecordsKeyedByName(format: $format, path: '');
        }

        /** @var mixed $first Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $first = $data[0] ?? [];
        $keys = is_array($first) ? array_keys($first) : [];
        $rows = $header && $data !== [] ? [$keys] : [];

        /** @var mixed $record Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($data as $index => $record) {
            $rows[] = self::record(record: $record, keys: $keys, header: $header, where: [$format, (string) $index]);
        }

        return $rows;
    }

    /**
     * @param list<array-key>      $keys  the first record's keys
     * @param array{string, string} $where the format and the record's index
     *
     * @return array<array-key, mixed>
     */
    private static function record(mixed $record, array $keys, bool $header, array $where): array
    {
        if (!is_array($record)) {
            throw UnencodableDataException::csvRecordNotAnArray(format: $where[0], path: $where[1]);
        }

        if (!$header) {
            return count($record) === count($keys)
                ? array_values($record)
                : throw UnencodableDataException::csvRecordOfAnotherWidth(format: $where[0], path: $where[1]);
        }

        $ordered = [];

        foreach ($keys as $key) {
            $ordered += [$key => array_key_exists($key, $record)
                ? $record[$key]
                : throw UnencodableDataException::csvRecordMissesAKey(format: $where[0], path: $where[1] . '.' . $key)];
        }

        return count($record) === count($keys)
            ? $ordered
            : throw UnencodableDataException::csvRecordHasOtherKeys(format: $where[0], path: $where[1]);
    }

    /**
     * @param array{string, string, bool} $quoting the separator, the enclosure, whether to escape formulas
     */
    private static function field(mixed $value, string $path, SerializationContext $context, array $quoting): string
    {
        if (!is_scalar($value) && $value !== null) {
            throw UnencodableDataException::csvNestedArray(format: $context->format, path: $path);
        }

        [$separator, $enclosure, $escapeFormulas] = $quoting;
        $text = ScalarText::of($value);

        if ($escapeFormulas && is_string($value) && $text !== '' && str_contains(self::FORMULA_STARTS, $text[0])) {
            $text = "'" . $text;
        }

        return strpbrk($text, $separator . $enclosure . "\r\n") === false
            ? $text
            : $enclosure . str_replace(search: $enclosure, replace: $enclosure . $enclosure, subject: $text) . $enclosure;
    }

    /**
     * @param list<list<string>> $records
     *
     * @return list<array<string, string>>
     */
    private static function named(array $records, string $format): array
    {
        $names = array_shift($records) ?? [];

        if (count(array_unique($names)) !== count($names)) {
            throw MalformedPayloadException::csvHeaderRepeatsAName($format);
        }

        $rows = [];

        foreach ($records as $index => $record) {
            if (count($record) !== count($names)) {
                throw MalformedPayloadException::csvRecordWidthDiffers(format: $format, record: $index + 2, fields: count($record), headerFields: count($names));
            }

            $rows[] = array_combine($names, $record);
        }

        return $rows;
    }
}
