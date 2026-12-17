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
 * break, with the enclosure doubled; records end with CRLF unless
 * 'line_break' is "\n". Fields hold scalars: a nested array is refused,
 * not written as "Array". Reading follows RFC 4180 in one pass (quoted
 * line breaks included); with 'header', repeated names or a record of
 * another width are malformed, never padded or cut.
 *
 * Preconditions: 'separator' and 'enclosure' (',' and '"' unless set) are
 * different single bytes, neither a line break; 'escape_formulas'
 * prefixes ' to string fields that start with =, +, -, @, tab, CR or
 * NUL, for files opened in spreadsheets; 'bom' writes a UTF-8 byte order
 * mark first. A byte order mark is always dropped on reading.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $engine->serialize([['id' => 1, 'note' => 'a, b']], 'csv')->payload; // "id,note\r\n1,\"a, b\"\r\n"
 *     $engine->deserialize("id,note\r\n1,\"a, b\"\r\n", 'csv');             // [['id' => '1', 'note' => 'a, b']]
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

            /** @var mixed $field */
            foreach ($row as $key => $field) {
                $fields[] = self::field(value: $field, path: ($index - $offset) . '.' . $key, context: $context, quoting: [$separator, $enclosure, $escapeFormulas]);
            }

            $lines .= implode($separator, $fields) . $lineBreak;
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
            : throw InvalidFormatException::invalidParameter(format: $context->format, parameter: 'enclosure', expected: 'a character other than the separator', given: 'the separator');
    }

    private static function character(SerializationContext $context, string $name, string $default): string
    {
        $character = $context->stringParameter($name, $default);

        return strlen($character) === 1 && $character !== "\r" && $character !== "\n"
            ? $character
            : throw InvalidFormatException::invalidParameter(format: $context->format, parameter: $name, expected: 'one single-byte character other than a line break', given: strlen($character) . ' bytes');
    }

    private static function lineBreak(SerializationContext $context): string
    {
        $lineBreak = $context->stringParameter('line_break', "\r\n");

        return $lineBreak === "\r\n" || $lineBreak === "\n"
            ? $lineBreak
            : throw InvalidFormatException::invalidParameter(format: $context->format, parameter: 'line_break', expected: 'CRLF or LF', given: 'another string');
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return list<array<array-key, mixed>> the rows to write, the header first
     */
    private static function rows(array $data, bool $header, string $format): array
    {
        if (!array_is_list($data)) {
            throw UnencodableDataException::cannotHold(format: $format, path: '', what: 'records keyed by name (CSV holds a list of records)');
        }

        /** @var mixed $first */
        $first = $data[0] ?? [];
        $keys = is_array($first) ? array_keys($first) : [];
        $rows = $header && $data !== [] ? [$keys] : [];

        /** @var mixed $record */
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
            throw UnencodableDataException::cannotHold(format: $where[0], path: $where[1], what: 'a record that is not an array');
        }

        if (!$header) {
            return count($record) === count($keys)
                ? array_values($record)
                : throw UnencodableDataException::cannotHold(format: $where[0], path: $where[1], what: 'a record of another width than the first');
        }

        $ordered = [];

        foreach ($keys as $key) {
            $ordered += [$key => array_key_exists($key, $record)
                ? $record[$key]
                : throw UnencodableDataException::cannotHold(format: $where[0], path: $where[1] . '.' . $key, what: "a record without one of the first record's keys")];
        }

        return count($record) === count($keys)
            ? $ordered
            : throw UnencodableDataException::cannotHold(format: $where[0], path: $where[1], what: "a record with keys the first record does not have");
    }

    /**
     * @param array{string, string, bool} $quoting the separator, the enclosure, whether to escape formulas
     */
    private static function field(mixed $value, string $path, SerializationContext $context, array $quoting): string
    {
        if (!is_scalar($value) && $value !== null) {
            throw UnencodableDataException::cannotHold(format: $context->format, path: $path, what: 'a nested array (CSV fields hold scalars)');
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
            throw MalformedPayloadException::because(format: $format, reason: 'the header repeats a name');
        }

        $rows = [];

        foreach ($records as $index => $record) {
            if (count($record) !== count($names)) {
                throw MalformedPayloadException::because(format: $format, reason: 'record ' . ($index + 2) . ' has ' . count($record) . ' fields, the header ' . count($names));
            }

            $rows[] = array_combine($names, $record);
        }

        return $rows;
    }
}
