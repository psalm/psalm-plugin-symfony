<?php // the services that the compiler removed as unused are not marked as used

namespace ContainerDeadCode\ServicesCompilerRemovedUnusedNotMarkedUsed;

final class Used
{
    public function __construct() {}
}

// error: UnusedClass "Class ContainerDeadCode\ServicesCompilerRemovedUnusedNotMarkedUsed\Removed is never used"
final class Removed
{
    public function __construct() {}
}
