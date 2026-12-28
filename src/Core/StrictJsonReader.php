<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

use JsonException;
use KaririCode\Serializer\Exception\InvalidFormatException;
use KaririCode\Serializer\Exception\MalformedPayloadException;
use KaririCode\Serializer\ValueObject\JsonObject;
use KaririCode\Serializer\ValueObject\ObservedJson;

// ── Core: StrictJsonReader ───────────────────────────────────────────
// Reads JSON whole, or refuses what PHP would change in silence.
// ─────────────────────────────────────────────────────────────────────

/**
 * Reads one JSON text and refuses what json_decode() accepts and
 * changes: an object that repeats a name (it keeps the last value) and a
 * number that is not the one written (12345678901234567890 loses digits,
 * 1e400 becomes INF, 1e-400 becomes 0). Names are compared after their
 * escapes are read, so "a" and "\u0061" are one name. Objects come back
 * as JsonObject and arrays as lists, so {} and [] stay apart.
 *
 * Preconditions: $depth, from 1 to 2147483647, counts objects and
 * arrays, the root being level 1.
 *
 * Thread-safety: an instance reads one text in one call; read() builds a
 * new one each time.
 *
 * Side effects: json_last_error() reports this call.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\StrictJsonReader;
 * use KaririCode\Serializer\ValueObject\JsonObject;
 * $object = StrictJsonReader::read('{"method":"ping","params":{}}');
 * assert($object instanceof JsonObject && $object->members['method'] === 'ping');
 * assert($object->members['params'] instanceof JsonObject);
 * ```
 *
 * References: RFC 8259 §4, §6; RFC 7493 §2.2, §2.3; ADR-010; SPEC-002 §5.
 *
 * @api
 */
final class StrictJsonReader
{
    private const array CONTAINER_CLOSERS = ['{' => '}', '[' => ']'];

    private int $position = 0;

    private function __construct(
        private readonly string $json,
        private readonly string $format,
        private readonly ?JsonNumberObservations $observations = null,
    ) {}

    /**
     * @param int<1, 2147483647> $depth
     *
     * @return JsonObject|list<mixed>|string|int|float|bool|null
     */
    public static function read(string $json, int $depth = 512, string $format = 'json'): JsonObject|array|string|int|float|bool|null
    {
        // json_validate() settles the grammar, the encoding and the depth, so
        // the walk below meets valid JSON only. Like json_decode(), it counts
        // the values inside the deepest array as a level of their own.
        self::validate(json: $json, depth: $depth, format: $format);

        return (new self(json: $json, format: $format))->value();
    }

    /**
     * Read strict JSON with every original number observed in source order.
     * Positive byte and work limits are mandatory. A number costs one unit
     * plus its path length. No result is exposed after any failed read.
     *
     * @param int<1, 2147483647> $depth
     */
    public static function readObserved(
        string $json,
        int $maxInputBytes,
        int $maxObservationWork,
        int $depth = 512,
    ): ObservedJson {
        $format = 'json';
        self::checkPositiveLimit(format: $format, parameter: 'maxInputBytes', value: $maxInputBytes);
        self::checkPositiveLimit(format: $format, parameter: 'maxObservationWork', value: $maxObservationWork);
        if (strlen($json) > $maxInputBytes) {
            throw MalformedPayloadException::jsonInputLimitExceeded(format: $format);
        }
        self::validate(json: $json, depth: $depth, format: $format);

        $observations = new JsonNumberObservations(remaining: $maxObservationWork, format: $format);
        $value = (new self(json: $json, format: $format, observations: $observations))->value();

        return new ObservedJson(value: $value, numbers: $observations->numbers());
    }

    /** @param int<1, 2147483647> $depth */
    private static function validate(string $json, int $depth, string $format): void
    {
        if (!json_validate(json: $json, depth: min($depth + 1, 2_147_483_647))) {
            throw MalformedPayloadException::jsonNotParsable(format: $format, previous: new JsonException(json_last_error_msg(), json_last_error()));
        }
    }

    private static function checkPositiveLimit(string $format, string $parameter, int $value): void
    {
        if ($value < 1) {
            throw InvalidFormatException::parameterOutOfRange(format: $format, parameter: $parameter, minimum: 1, maximum: PHP_INT_MAX);
        }
    }

    /**
     * @return JsonObject|list<mixed>|string|int|float|bool|null
     */
    private function value(): JsonObject|array|string|int|float|bool|null
    {
        $this->skipSpace();

        return $this->startsContainer() ? $this->container() : $this->scalar();
    }

    /**
     * The grammar and depth have already been checked by json_validate().
     * An explicit frame stack retains unfinished containers instead of
     * consuming PHP call frames for each nesting level.
     *
     * @return JsonObject|list<mixed>
     */
    private function container(): JsonObject|array
    {
        $closing = $this->openContainer();
        /** @var array<array-key, mixed> $members */
        $members = [];
        /** @var list<array{'}'|']', array<array-key, mixed>, ?string}> $parents */
        $parents = [];

        while (true) {
            if ($this->closes($closing)) {
                $value = self::completedContainer(closing: $closing, members: $members);
                if ([] === $parents) {
                    return $value;
                }

                [$closing, $members, $name] = array_pop($parents);
            } else {
                $name = $this->beginChild($closing, $members);
                $opening = $this->json[$this->position];
                if (isset(self::CONTAINER_CLOSERS[$opening])) {
                    $parents[] = [$closing, $members, $name];
                    ++$this->position;
                    $closing = self::CONTAINER_CLOSERS[$opening];
                    $members = [];
                    continue;
                }

                $value = $this->scalar();
            }

            if (null === $name) {
                $members[] = $value;
            } else {
                $members[$name] = $value;
            }

            $this->observations?->leave();
        }
    }

    /**
     * @param '}'|']' $closing
     * @param array<array-key, mixed> $members
     * @return JsonObject|list<mixed>
     */
    private static function completedContainer(string $closing, array $members): JsonObject|array
    {
        return '}' === $closing ? new JsonObject($members) : array_values($members);
    }

    private function startsContainer(): bool
    {
        $character = $this->json[$this->position];

        return '{' === $character || '[' === $character;
    }

    /** @return '}'|']' */
    private function openContainer(): string
    {
        return '{' === $this->json[$this->position++] ? '}' : ']';
    }

    /**
     * @param '}'|']' $closing
     * @param array<array-key, mixed> $members
     */
    private function beginChild(string $closing, array $members): ?string
    {
        $name = null;
        if ('}' === $closing) {
            $offset = $this->position;
            $name = $this->text();
            if (array_key_exists($name, $members)) {
                throw MalformedPayloadException::jsonRepeatsAName(format: $this->format, offset: $offset);
            }

            $this->skipSpace();
            ++$this->position; // the colon
        }

        $this->observations?->enter($name ?? count($members));
        $this->skipSpace();

        return $name;
    }

    private function scalar(): string|int|float|bool|null
    {
        return match ($this->json[$this->position]) {
            '"' => $this->text(),
            't' => $this->literal(length: 4, value: true),
            'f' => $this->literal(length: 5, value: false),
            'n' => $this->literal(length: 4, value: null),
            default => $this->number(),
        };
    }

    /**
     * Moves to the next item, past white space and the comma before it, or
     * past the bracket that closes the container.
     */
    private function closes(string $bracket): bool
    {
        $character = $this->json[$this->position];
        if (',' === $character) {
            $character = $this->json[++$this->position];
        }
        // The validated grammar admits only JSON whitespace here below U+0021.
        if ($character <= ' ') {
            $this->position += strspn(string: $this->json, characters: " \t\n\r,", offset: $this->position);
            $character = $this->json[$this->position];
        }

        if ($character !== $bracket) {
            return false;
        }

        ++$this->position;

        return true;
    }

    private function skipSpace(): void
    {
        if ($this->json[$this->position] <= ' ') {
            $this->position += strspn(string: $this->json, characters: " \t\n\r", offset: $this->position);
        }
    }

    private function text(): string
    {
        $start = $this->position;
        ++$this->position;
        $this->position += strcspn(string: $this->json, characters: '"\\', offset: $this->position);

        if ($this->json[$this->position] === '"') {
            ++$this->position;

            return substr(string: $this->json, offset: $start + 1, length: $this->position - $start - 2);
        }

        while ($this->json[$this->position] === '\\') {
            $this->position += 2;
            $this->position += strcspn(string: $this->json, characters: '"\\', offset: $this->position);
        }

        ++$this->position;

        /** @var string A quoted token decodes to a string; json_decode() declares mixed (E-077) */
        return json_decode(json: substr(string: $this->json, offset: $start, length: $this->position - $start), flags: JSON_THROW_ON_ERROR);
    }

    private function literal(int $length, ?bool $value): ?bool
    {
        $this->position += $length;

        return $value;
    }

    private function number(): int|float
    {
        $offset = $this->position;
        $length = strspn(string: $this->json, characters: '+-.0123456789Ee', offset: $offset);
        $digits = substr(string: $this->json, offset: $offset, length: $length);
        $this->position += $length;

        $value = self::kept($digits) ?? throw MalformedPayloadException::jsonNumberWouldChange(format: $this->format, offset: $offset);
        $this->observations?->record($offset, $digits);

        return $value;
    }

    /**
     * The number as PHP holds it, or null when it is not the one written: an
     * integer whose digits neither an int nor a float keeps, a number that
     * becomes INF, a number other than zero that becomes 0. A fraction is read
     * to the nearest float, as every reader of doubles does.
     */
    private static function kept(string $digits): int|float|null
    {
        $integral = strpbrk($digits, '.Ee') === false;

        if ($integral && ($digits === (string) (int) $digits || $digits === '-0')) {
            return (int) $digits;
        }

        $float = (float) $digits;

        return match (true) {
            !is_finite($float) => null,
            $integral => CanonicalNumber::keeps($digits) ? $float : null,
            $float === 0.0 && preg_match('/\A-?[0.]*[1-9]/', $digits) === 1 => null,
            default => $float,
        };
    }
}
