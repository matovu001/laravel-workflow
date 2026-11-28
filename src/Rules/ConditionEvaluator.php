<?php

namespace Matrich\Workflow\Rules;

use Matrich\Workflow\Exceptions\InvalidRuleException;

/**
 * Evaluates a step's rule against the subject's data.
 *
 * A rule is an array like:
 *
 *   ['field' => 'amount', 'operator' => '>', 'value' => 500]
 *   ['field' => 'qualification', 'operator' => 'in', 'value' => ['CPA', 'ACCA']]
 *   ['all' => [ [...], [...] ]]   // AND group
 *   ['any' => [ [...], [...] ]]   // OR group
 *
 * Operators: =, !=, >, >=, <, <=, in, not_in, contains.
 * The field can be ANY key in the subject data — amount, days,
 * qualification, role, department, country, ... — nothing is hardcoded.
 * A null / empty rule always matches (the step always runs).
 */
class ConditionEvaluator
{
    public static function matches(?array $rule, array $data): bool
    {
        if ($rule === null || $rule === []) {
            return true;
        }

        if (isset($rule['all'])) {
            return self::allMatch((array) $rule['all'], $data);
        }

        if (isset($rule['any'])) {
            return self::anyMatch((array) $rule['any'], $data);
        }

        return self::conditionMatches($rule, $data);
    }

    protected static function allMatch(array $conditions, array $data): bool
    {
        foreach ($conditions as $condition) {
            if (! self::matches($condition, $data)) {
                return false;
            }
        }

        return true;
    }

    protected static function anyMatch(array $conditions, array $data): bool
    {
        foreach ($conditions as $condition) {
            if (self::matches($condition, $data)) {
                return true;
            }
        }

        return false;
    }

    protected static function conditionMatches(array $condition, array $data): bool
    {
        $field = $condition['field'] ?? null;
        $operator = $condition['operator'] ?? '=';
        $expected = $condition['value'] ?? null;

        if ($field === null) {
            throw new InvalidRuleException('A rule condition needs a "field".');
        }

        $actual = $data[$field] ?? null;

        return match ($operator) {
            '=', '==' => $actual == $expected,
            '!=', '<>' => $actual != $expected,
            '>' => $actual > $expected,
            '>=' => $actual >= $expected,
            '<' => $actual < $expected,
            '<=' => $actual <= $expected,
            'in' => in_array($actual, (array) $expected, false),
            'not_in' => ! in_array($actual, (array) $expected, false),
            'contains' => is_string($actual) && is_string($expected)
                ? str_contains($actual, $expected)
                : (is_array($actual) && in_array($expected, $actual, false)),
            default => throw new InvalidRuleException("Unknown rule operator '{$operator}'."),
        };
    }
}
