<?php

namespace Tests\Feature\MyTel\Api;

use Illuminate\Testing\TestResponse;
use LogicException;

/**
 * docs/api/openapi.yaml as the contract between the specification and the
 * console (API-006): what it documents, the routes must serve, answer for
 * answer.
 *
 * The document is at the repository root, outside the application tree. A test
 * run that has the whole repository reads it from there: CI, and the container
 * runner (scripts/dev/test-php.sh), which mounts the repository read-only
 * around the application directory. One that has only upstream/cortendesk
 * names it in MYTEL_OPENAPI_SPEC. Where neither is at hand the contract tests
 * say so and skip — they do not pass silently over a document they never read.
 */
final class ApiSpec
{
    public const RELATIVE = 'docs/api/openapi.yaml';

    public const METHODS = ['get', 'post', 'put', 'patch', 'delete'];

    public const UNREACHABLE = 'docs/api/openapi.yaml is not reachable from this test run. It is read from the repository root (CI, and the container runner, which mounts the repository); a run that has only upstream/cortendesk names it in MYTEL_OPENAPI_SPEC.';

    private const SENTINEL = '/api/v1/the-specification-is-unreachable';

    private static ?array $document = null;

    public static function file(): ?string
    {
        $candidates = [
            getenv('MYTEL_OPENAPI_SPEC') ?: null,
            // A checkout: the application is upstream/cortendesk, the document at the repository root.
            dirname(__DIR__, 6).'/'.self::RELATIVE,
            // The application tree alone, with the document copied into it.
            dirname(__DIR__, 4).'/docs/api/openapi.yaml',
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '' && is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    public static function reachable(): bool
    {
        return self::file() !== null;
    }

    /** @return array<string, mixed> */
    public static function load(): array
    {
        if (self::$document === null) {
            $file = self::file() ?? throw new LogicException(self::UNREACHABLE);
            self::$document = Yaml::parseFile($file);
        }

        return self::$document;
    }

    /** Every operation of the specification, for a Pest dataset: "GET /api/v1/users" => [GET, /api/v1/users]. @return array<string, array{0: string, 1: string}> */
    public static function operations(): array
    {
        if (! self::reachable()) {
            return ['the specification is unreachable' => ['GET', self::SENTINEL]];
        }

        $out = [];

        foreach (self::load()['paths'] ?? [] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                if (in_array($method, self::METHODS, true)) {
                    $out[strtoupper($method).' '.$path] = [strtoupper($method), $path];
                }
            }
        }

        return $out ?: ['the specification has no operation' => ['GET', self::SENTINEL]];
    }

    public static function isSentinel(string $path): bool
    {
        return $path === self::SENTINEL;
    }

    /** @return array<string, mixed> */
    public static function operation(string $method, string $path): array
    {
        return self::load()['paths'][$path][strtolower($method)]
            ?? throw new LogicException("The specification has no $method $path.");
    }

    /** "GET /api/v1/users" of a route, the way the dataset names it. */
    public static function name(string $method, string $path): string
    {
        return strtoupper($method).' '.$path;
    }

    /** A schema with its $ref followed and its allOf merged into one. @param  array<string, mixed>  $schema  @return array<string, mixed> */
    public static function resolve(array $schema): array
    {
        if (isset($schema['$ref'])) {
            $node = self::load();

            // "#/components/schemas/User": a pointer into the document, from its root.
            foreach (explode('/', ltrim((string) $schema['$ref'], '#/')) as $segment) {
                $node = $node[str_replace(['~1', '~0'], ['/', '~'], $segment)]
                    ?? throw new LogicException('The specification points at '.$schema['$ref'].', which does not exist.');
            }

            return self::resolve($node);
        }

        if (isset($schema['allOf'])) {
            $merged = [];

            foreach ($schema['allOf'] as $part) {
                foreach (self::resolve($part) as $key => $value) {
                    if ($key === 'properties') {
                        $merged['properties'] = array_merge($merged['properties'] ?? [], $value);
                    } elseif ($key === 'required') {
                        $merged['required'] = array_values(array_unique(array_merge($merged['required'] ?? [], $value)));
                    } else {
                        $merged[$key] = $value;
                    }
                }
            }

            return $merged;
        }

        return $schema;
    }

    /**
     * A value against a schema, both ways: it has no field the schema does not
     * document, it has every field the schema requires, and each field has the
     * documented type. A schema without properties (a free-form map) is not
     * looked into.
     */
    public static function assertShape(mixed $actual, array $schema, string $where): void
    {
        $schema = self::resolve($schema);
        $types = array_map('strval', is_array($schema['type'] ?? null) ? $schema['type'] : [$schema['type'] ?? 'string']);

        if (in_array('null', $types, true) || ($schema['nullable'] ?? false) === true) {
            $types[] = 'null';
        }

        if ($actual === null) {
            expect(in_array('null', $types, true))->toBeTrue("$where is null, which the specification does not allow");

            return;
        }

        if (isset($schema['enum'])) {
            expect(in_array($actual, $schema['enum'], true))->toBeTrue("$where is not one of the documented values");
        }

        if (is_array($actual)) {
            if (array_is_list($actual)) {
                expect(in_array('array', $types, true))->toBeTrue("$where is a list, which the specification does not say");
                $items = self::resolve($schema['items'] ?? throw new LogicException("$where: a list schema without items"));

                foreach ($actual as $index => $item) {
                    self::assertShape($item, $items, "{$where}[$index]");
                }

                return;
            }

            if (isset($schema['properties'])) {
                $documented = array_keys($schema['properties']);

                expect(array_values(array_diff(array_keys($actual), $documented)))->toBe([],
                    "$where has a field the specification does not document");
                expect(array_values(array_diff($schema['required'] ?? [], array_keys($actual))))->toBe([],
                    "$where lacks a field the specification requires");

                foreach ($actual as $field => $value) {
                    if (isset($schema['properties'][$field])) {
                        self::assertShape($value, $schema['properties'][$field], "$where.$field");
                    }
                }

                return;
            }
        }

        $php = match (true) {
            is_bool($actual) => 'boolean',
            is_int($actual) => 'integer',
            is_float($actual) => 'number',
            is_string($actual) => 'string',
            default => 'object',
        };

        if ($types !== ['string'] || ! is_string($actual)) {
            expect(in_array($php, $types, true))->toBeTrue("$where is a $php, which the specification does not say");
        }
    }

    /**
     * The answer of a call made exactly as the specification documents it: the
     * status is one it documents for the operation, the success answer is in
     * the envelope the schema describes, and the schema documents the answer
     * field for field.
     */
    public static function assertAnswer(TestResponse $response, string $method, string $path): void
    {
        $operation = self::operation($method, $path);
        $status = (string) $response->getStatusCode();
        $name = self::name($method, $path);

        expect(in_array($status, array_map('strval', array_keys($operation['responses'])), true))->toBeTrue("$name answered $status, which the specification does not document");
        expect((int) $status)->toBeLessThan(400, "$name answered $status to a request made as documented");

        $described = $operation['responses'][$status] ?? $operation['responses'][(int) $status];
        $json = $described['content']['application/json'] ?? throw new LogicException("$name: no JSON answer documented for $status");

        expect(array_key_exists('example', $json))->toBeTrue("$name documents no example for $status");

        $body = $response->json();

        expect($body['code'] ?? null)->toBe(0, "$name: the envelope's code on $status");

        self::assertShape($body, $json['schema'], $name);
    }
}
