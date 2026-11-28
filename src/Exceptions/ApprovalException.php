<?php

namespace Matrich\Workflow\Exceptions;

/** Thrown when an approval cannot be recorded (wrong approver, expired token, already decided). */
class ApprovalException extends WorkflowException
{
}
