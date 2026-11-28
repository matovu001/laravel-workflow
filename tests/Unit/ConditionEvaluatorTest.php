<?php

use Matrich\Workflow\Exceptions\InvalidRuleException;
use Matrich\Workflow\Rules\ConditionEvaluator;

it('matches amount and qualification rules', function () {
    $data = ['amount' => 750, 'qualification' => 'CPA', 'department' => 'finance', 'days' => 3];

    expect(ConditionEvaluator::matches(['field' => 'amount', 'operator' => '>', 'value' => 500], $data))->toBeTrue();
    expect(ConditionEvaluator::matches(['field' => 'amount', 'operator' => '>', 'value' => 1000], $data))->toBeFalse();
    expect(ConditionEvaluator::matches(['field' => 'qualification', 'operator' => 'in', 'value' => ['CPA', 'ACCA']], $data))->toBeTrue();
    expect(ConditionEvaluator::matches(['field' => 'qualification', 'operator' => 'in', 'value' => ['MBA']], $data))->toBeFalse();
    expect(ConditionEvaluator::matches(['field' => 'department', 'operator' => '=', 'value' => 'finance'], $data))->toBeTrue();
    expect(ConditionEvaluator::matches(null, $data))->toBeTrue(); // no rule = always runs
});

it('evaluates AND and OR groups', function () {
    $data = ['amount' => 750, 'country' => 'UG', 'role' => 'manager'];

    $and = ['all' => [
        ['field' => 'amount', 'operator' => '>', 'value' => 500],
        ['field' => 'country', 'operator' => '=', 'value' => 'UG'],
    ]];
    expect(ConditionEvaluator::matches($and, $data))->toBeTrue();

    $or = ['any' => [
        ['field' => 'amount', 'operator' => '>', 'value' => 1000],
        ['field' => 'role', 'operator' => '=', 'value' => 'manager'],
    ]];
    expect(ConditionEvaluator::matches($or, $data))->toBeTrue();
    expect(ConditionEvaluator::matches(['any' => [
        ['field' => 'amount', 'operator' => '>', 'value' => 1000],
        ['field' => 'role', 'operator' => '=', 'value' => 'admin'],
    ]], $data))->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| Operator matrix
|--------------------------------------------------------------------------
| One test per operator, driven by a dataset: each entry is
| [rule, subject data, expected result]. Pest runs the test once
| per entry and shows the entry's name (e.g. "it evaluates every
| operator with (greater than)").
*/
dataset('operators', [
    'equals' => [['field' => 'amount', 'operator' => '=', 'value' => 750], ['amount' => 750], true],
    'equals, no match' => [['field' => 'amount', 'operator' => '=', 'value' => 100], ['amount' => 750], false],
    'not equals' => [['field' => 'department', 'operator' => '!=', 'value' => 'hr'], ['department' => 'finance'], true],
    'not equals, no match' => [['field' => 'department', 'operator' => '!=', 'value' => 'finance'], ['department' => 'finance'], false],
    'greater than' => [['field' => 'amount', 'operator' => '>', 'value' => 500], ['amount' => 750], true],
    'greater than, equal is not greater' => [['field' => 'amount', 'operator' => '>', 'value' => 750], ['amount' => 750], false],
    'greater than or equal' => [['field' => 'amount', 'operator' => '>=', 'value' => 750], ['amount' => 750], true],
    'greater than or equal, below' => [['field' => 'amount', 'operator' => '>=', 'value' => 751], ['amount' => 750], false],
    'less than' => [['field' => 'days', 'operator' => '<', 'value' => 5], ['days' => 3], true],
    'less than, equal is not less' => [['field' => 'days', 'operator' => '<', 'value' => 3], ['days' => 3], false],
    'less than or equal' => [['field' => 'days', 'operator' => '<=', 'value' => 3], ['days' => 3], true],
    'less than or equal, above' => [['field' => 'days', 'operator' => '<=', 'value' => 2], ['days' => 3], false],
    'in list' => [['field' => 'qualification', 'operator' => 'in', 'value' => ['CPA', 'ACCA']], ['qualification' => 'ACCA'], true],
    'in list, no match' => [['field' => 'qualification', 'operator' => 'in', 'value' => ['CPA', 'ACCA']], ['qualification' => 'MBA'], false],
    'not in list' => [['field' => 'qualification', 'operator' => 'not_in', 'value' => ['MBA']], ['qualification' => 'CPA'], true],
    'not in list, no match' => [['field' => 'qualification', 'operator' => 'not_in', 'value' => ['CPA']], ['qualification' => 'CPA'], false],
    'contains in a string' => [['field' => 'description', 'operator' => 'contains', 'value' => 'travel'], ['description' => 'Conference travel'], true],
    'contains in a string, no match' => [['field' => 'description', 'operator' => 'contains', 'value' => 'hotel'], ['description' => 'Conference travel'], false],
    'contains in an array' => [['field' => 'tags', 'operator' => 'contains', 'value' => 'urgent'], ['tags' => ['urgent', 'finance']], true],
    'contains in an array, no match' => [['field' => 'tags', 'operator' => 'contains', 'value' => 'audit'], ['tags' => ['urgent', 'finance']], false],
]);

it('evaluates every operator', function (array $rule, array $data, bool $expected) {
    expect(ConditionEvaluator::matches($rule, $data))->toBe($expected);
})->with('operators');

it('treats a missing field as null', function () {
    expect(ConditionEvaluator::matches(['field' => 'amount', 'operator' => '=', 'value' => null], []))->toBeTrue();
    expect(ConditionEvaluator::matches(['field' => 'country', 'operator' => '!=', 'value' => 'UG'], []))->toBeTrue();
    expect(ConditionEvaluator::matches(['field' => 'amount', 'operator' => '>', 'value' => 500], []))->toBeFalse();
});

it('always matches when the rule is null or empty', function () {
    expect(ConditionEvaluator::matches(null, ['amount' => 1]))->toBeTrue();
    expect(ConditionEvaluator::matches([], ['amount' => 1]))->toBeTrue();
});

it('throws on a rule with no field', function () {
    expect(fn () => ConditionEvaluator::matches(['operator' => '=', 'value' => 1], ['amount' => 1]))
        ->toThrow(InvalidRuleException::class, 'needs a "field"');
});

it('throws on an unknown operator', function () {
    expect(fn () => ConditionEvaluator::matches(['field' => 'amount', 'operator' => '≈', 'value' => 1], ['amount' => 1]))
        ->toThrow(InvalidRuleException::class, 'Unknown rule operator');
});

it('evaluates nested AND/OR groups', function () {
    $data = ['amount' => 750, 'country' => 'UG', 'role' => 'staff'];

    $rule = ['all' => [
        ['field' => 'amount', 'operator' => '>', 'value' => 500],
        ['any' => [
            ['field' => 'country', 'operator' => '=', 'value' => 'UG'],
            ['field' => 'role', 'operator' => '=', 'value' => 'manager'],
        ]],
    ]];
    expect(ConditionEvaluator::matches($rule, $data))->toBeTrue();

    $rule['all'][1]['any'][0]['value'] = 'KE'; // country no longer matches
    expect(ConditionEvaluator::matches($rule, $data))->toBeFalse();
});
