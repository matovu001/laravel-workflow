<?php

namespace Matovu\Workflow\Tests\Unit;

use Matovu\Workflow\Actions\ValidateLeaveBalanceAction;
use Matovu\Workflow\Exceptions\StepNotFoundException;
use Matovu\Workflow\Services\StepRegistry;
use Matovu\Workflow\Tests\TestCase;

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
