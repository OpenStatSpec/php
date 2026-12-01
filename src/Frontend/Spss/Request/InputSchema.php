<?php

declare(strict_types=1);

namespace OpenStatSpec\Frontend\Spss\Request;

use OpenStatSpec\Transformation\Diagnostic\TransformationFailure;

final readonly class InputSchema
{
    /** @var non-empty-list<InputVariable> */
    public array $variables;

    /** @param array<mixed> $variables */
    public function __construct(array $variables)
    {
        if ($variables === [] || !array_is_list($variables)) {
            self::schema('$.input_schema.variables', 'Variables must be a non-empty ordered array.');
        }
        $validated = [];
        $keys = [];
        foreach ($variables as $index => $variable) {
            if (!$variable instanceof InputVariable) {
                self::schema('$.input_schema.variables', 'Every schema variable must be an InputVariable.');
            }
            $key = self::matchKey($variable->name);
            if (isset($keys[$key])) {
                self::schema('$.input_schema.variables[' . $index . '].name', 'Variable names must differ case-insensitively.');
            }
            $keys[$key] = true;
            $validated[] = $variable;
        }
        $this->variables = $validated;
    }

    /**
     * Case-insensitive name key: the unconditional per-code-point lowercase
     * mapping. Mapping each code point alone keeps mb_strtolower's full
     * mappings but never applies the context-sensitive Final_Sigma rule.
     */
    public static function matchKey(string $name): string
    {
        return implode('', array_map(
            static fn(string $character): string => mb_strtolower($character, 'UTF-8'),
            mb_str_split($name, 1, 'UTF-8'),
        ));
    }

    public static function fromArray(mixed $raw, string $path = '$.input_schema'): self
    {
        if (!is_array($raw) || array_is_list($raw)) {
            self::schema($path, 'Input schema must be an object.');
        }
        $keys = array_keys($raw);
        sort($keys, SORT_STRING);
        if ($keys !== ['variables']) {
            self::schema($path, 'Object has missing or extra members.');
        }
        $variables = $raw['variables'];
        if (!is_array($variables) || !array_is_list($variables) || $variables === []) {
            self::schema($path . '.variables', 'Variables must be a non-empty ordered array.');
        }

        return new self(array_map(
            static fn(mixed $variable, int $index): InputVariable => InputVariable::fromArray(
                $variable,
                $path . '.variables[' . $index . ']',
            ),
            $variables,
            array_keys($variables),
        ));
    }

    private static function schema(string $path, string $message): never
    {
        throw TransformationFailure::at('request_schema_invalid', $path, $message);
    }
}
