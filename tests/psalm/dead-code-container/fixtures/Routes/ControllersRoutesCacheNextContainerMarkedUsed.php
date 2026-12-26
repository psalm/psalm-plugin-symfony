<?php // Controllers from the routes cache next to the container are marked as used

namespace Routes\ControllersRoutesCacheNextContainerMarkedUsed;

final class ServiceController
{
    public function show(): void {}
    // error: PossiblyUnusedMethod "Cannot find any calls to method Routes\ControllersRoutesCacheNextContainerMarkedUsed\ServiceController::unused"
    public function unused(): void {}
}

final class ClassController
{
    public function __construct() {}
    public function show(): void {}
}

final class InvokableController
{
    public function __invoke(): void {}
}

final class ArrayController
{
    public function show(): void {}
}
