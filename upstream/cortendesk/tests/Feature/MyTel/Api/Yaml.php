<?php

namespace Tests\Feature\MyTel\Api;

use LogicException;

/**
 * Reads the subset of YAML that docs/api/openapi.yaml is written in.
 *
 * The console has no YAML library (none is needed at run time), so the
 * contract test carries this reader instead of a dependency. It covers block
 * mappings and sequences, flow sequences of scalars, quoted and plain scalars
 * and comments — and refuses, with the line number, anything else, so a
 * construct it cannot read never passes for a value it happens to resemble.
 *
 * @phpstan-type Line array{indent: int, text: string, line: int}
 */
final class Yaml
{
    /** @var list<Line> */
    private array $lines;

    /** @param  list<Line>  $lines */
    private function __construct(array $lines)
    {
        $this->lines = $lines;
    }

    /** @return array<string, mixed>|list<mixed>|scalar|null */
    public static function parseFile(string $path): mixed
    {
        $lines = [];

        foreach (file($path) ?: [] as $number => $raw) {
            $text = rtrim($raw, "\r\n");
            $trimmed = ltrim($text, ' ');

            if ($trimmed === '' || $trimmed[0] === '#') {
                continue;
            }

            $lines[] = ['indent' => strlen($text) - strlen($trimmed), 'text' => $trimmed, 'line' => $number + 1];
        }

        if ($lines === []) {
            return null;
        }

        return (new self($lines))->block(0)[0];
    }

    /** A block that starts on line $i: a mapping, a sequence or (one line) a scalar. @return array{0: mixed, 1: int} */
    private function block(int $i): array
    {
        $text = $this->lines[$i]['text'];

        if (str_starts_with($text, '- ') || $text === '-') {
            return $this->sequence($i);
        }

        if (self::keyEnd($text) === null) {
            return [self::scalar($text, $this->lines[$i]['line']), $i + 1];
        }

        return $this->mapping($i);
    }

    /** @return array{0: array<string, mixed>, 1: int} */
    private function mapping(int $i): array
    {
        $indent = $this->lines[$i]['indent'];
        $out = [];

        for (; isset($this->lines[$i]) && $this->lines[$i]['indent'] === $indent; $i++) {
            $text = $this->lines[$i]['text'];
            $colon = self::keyEnd($text);

            if ($colon === null || str_starts_with($text, '- ')) {
                throw new LogicException('YAML: expected "key: value" on line '.$this->lines[$i]['line']);
            }

            $key = self::scalar(substr($text, 0, $colon), $this->lines[$i]['line']);
            $rest = ltrim(substr($text, $colon + 1), ' ');

            if ($rest === '' || str_starts_with($rest, '#')) {
                if (isset($this->lines[$i + 1]) && $this->lines[$i + 1]['indent'] > $indent) {
                    [$out[$key], $i] = $this->block($i + 1);
                    $i--;
                } else {
                    $out[$key] = null;
                }
            } else {
                $out[$key] = self::scalar($rest, $this->lines[$i]['line']);
            }
        }

        return [$out, $i];
    }

    /** @return array{0: list<mixed>, 1: int} */
    private function sequence(int $i): array
    {
        $indent = $this->lines[$i]['indent'];
        $out = [];

        for (; isset($this->lines[$i]) && $this->lines[$i]['indent'] === $indent
            && (str_starts_with($this->lines[$i]['text'], '- ') || $this->lines[$i]['text'] === '-'); $i++) {
            $item = substr($this->lines[$i]['text'], 1);

            if (trim($item) === '') {
                if (isset($this->lines[$i + 1]) && $this->lines[$i + 1]['indent'] > $indent) {
                    [$value, $i] = $this->block($i + 1);
                    $i--;
                } else {
                    $value = null;
                }
            } else {
                // The item is a node that starts after the dash, on the dash's line.
                $this->lines[$i] = [
                    'indent' => $indent + 1 + strlen($item) - strlen(ltrim($item, ' ')),
                    'text' => ltrim($item, ' '),
                    'line' => $this->lines[$i]['line'],
                ];
                [$value, $i] = $this->block($i);
                $i--;
            }

            $out[] = $value;
        }

        return [$out, $i];
    }

    /** Where the key of a "key: value" line ends (its colon), or null when the line has no key. */
    private static function keyEnd(string $text): ?int
    {
        if ($text === '') {
            return null;
        }

        if (in_array($text[0], ['"', "'"], true)) {
            $quote = strpos($text, $text[0], 1);

            $colon = $quote === false ? false : strpos($text, ':', $quote);

            return $colon === false ? null : $colon;
        }

        $pos = strpos($text, ':');

        while ($pos !== false) {
            if ($pos === strlen($text) - 1 || $text[$pos + 1] === ' ') {
                return $pos;
            }

            $pos = strpos($text, ':', $pos + 1);
        }

        return null;
    }

    private static function scalar(string $text, int $line): mixed
    {
        $text = self::withoutComment($text);

        if ($text === '') {
            return null;
        }

        if ($text[0] === '[') {
            if (! str_ends_with($text, ']')) {
                throw new LogicException("YAML: unclosed flow sequence on line $line");
            }

            $inner = trim(substr($text, 1, -1));

            if ($inner === '') {
                return [];
            }

            return array_map(fn (string $item) => self::scalar($item, $line), preg_split('/,\s+/', $inner) ?: []);
        }

        if ($text[0] === '{') {
            throw new LogicException("YAML: flow mappings are not read; write a block on line $line");
        }

        if ($text[0] === '"' || $text[0] === "'") {
            $quote = $text[0];
            $end = strrpos($text, $quote);

            if ($end === 0) {
                throw new LogicException("YAML: unclosed quote on line $line");
            }

            return $quote === "'"
                ? str_replace("''", "'", substr($text, 1, $end - 1))
                : json_decode(substr($text, 0, $end + 1), true, flags: JSON_THROW_ON_ERROR);
        }

        return match (strtolower($text)) {
            'true' => true,
            'false' => false,
            'null', '~' => null,
            default => is_numeric($text) ? ($text === (string) (int) $text ? (int) $text : (float) $text) : $text,
        };
    }

    /** A comment starts at a "#" that follows a space, or begins the line, outside quotes. */
    private static function withoutComment(string $text): string
    {
        $quote = null;

        for ($p = 0, $length = strlen($text); $p < $length; $p++) {
            $char = $text[$p];

            if ($quote !== null) {
                if ($char === '\\' && $quote === '"') {
                    $p++;
                } elseif ($char === $quote) {
                    $quote = null;
                }

                continue;
            }

            if ($char === '"' || $char === "'") {
                $quote = $char;
            } elseif ($char === '#' && ($p === 0 || $text[$p - 1] === ' ')) {
                return trim(substr($text, 0, $p));
            }
        }

        return trim($text);
    }
}
