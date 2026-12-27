<?php // The controllers in the routes cache are used, here in var/cache/dev as there is no XML file of the container

namespace Routes\ActionInRoutesCacheIsUsed;

final class CachedController
{
    public function fromCache(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method Routes\ActionInRoutesCacheIsUsed\CachedController::unused"
    public function unused(): void {}
}
