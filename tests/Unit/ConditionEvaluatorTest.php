<?php

namespace Matrich\Workflow\Tests\Unit;

use Matrich\Workflow\Rules\ConditionEvaluator;
use Matrich\Workflow\Tests\TestCase;

class ConditionEvaluatorTest extends TestCase
{
    /** @test */
    public function it_matches_amount_and_qualification_rules(): void
    {
        $data = ['amount' => 750, 'qualification' => 'CPA', 'department' => 'finance', 'days' => 3];

        $this->assertTrue(ConditionEvaluator::matches(['field' => 'amount', 'operator' => '>', 'value' => 500], $data));
        $this->assertFalse(ConditionEvaluator::matches(['field' => 'amount', 'operator' => '>', 'value' => 1000], $data));
        $this->assertTrue(ConditionEvaluator::matches(['field' => 'qualification', 'operator' => 'in', 'value' => ['CPA', 'ACCA']], $data));
        $this->assertFalse(ConditionEvaluator::matches(['field' => 'qualification', 'operator' => 'in', 'value' => ['MBA']], $data));
        $this->assertTrue(ConditionEvaluator::matches(['field' => 'department', 'operator' => '=', 'value' => 'finance'], $data));
        $this->assertTrue(ConditionEvaluator::matches(null, $data)); // no rule = always runs
    }

    /** @test */
    public function it_evaluates_and_or_groups(): void
    {
        $data = ['amount' => 750, 'country' => 'UG', 'role' => 'manager'];

        $and = ['all' => [
            ['field' => 'amount', 'operator' => '>', 'value' => 500],
            ['field' => 'country', 'operator' => '=', 'value' => 'UG'],
        ]];
        $this->assertTrue(ConditionEvaluator::matches($and, $data));

        $or = ['any' => [
            ['field' => 'amount', 'operator' => '>', 'value' => 1000],
            ['field' => 'role', 'operator' => '=', 'value' => 'manager'],
        ]];
        $this->assertTrue(ConditionEvaluator::matches($or, $data));
        $this->assertFalse(ConditionEvaluator::matches(['any' => [
            ['field' => 'amount', 'operator' => '>', 'value' => 1000],
            ['field' => 'role', 'operator' => '=', 'value' => 'admin'],
        ]], $data));
    }
}
