<?php // The controllers in the routes cache are used, here in url_generating_routes.php next to the XML file of the container

namespace Routes;

// The route names the service of the controller
final class ServiceController
{
    public function show(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method Routes\ServiceController::unused"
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
