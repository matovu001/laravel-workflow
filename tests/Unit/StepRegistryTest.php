<?php

namespace Matrich\Workflow\Tests\Unit;

use Matrich\Workflow\Actions\ValidateLeaveBalanceAction;
use Matrich\Workflow\Exceptions\StepNotFoundException;
use Matrich\Workflow\Services\StepRegistry;
use Matrich\Workflow\Tests\TestCase;

class StepRegistryTest extends TestCase
{
    /** @test */
    public function it_resolves_registered_actions_and_rejects_unknown_keys(): void
    {
        $registry = new StepRegistry();
        $registry->register('validate_leave_balance', ValidateLeaveBalanceAction::class);

        $this->assertTrue($registry->has('validate_leave_balance'));
        $this->assertInstanceOf(ValidateLeaveBalanceAction::class, $registry->make('validate_leave_balance'));

        $this->expectException(StepNotFoundException::class);
        $registry->make('does_not_exist');
    }
}
