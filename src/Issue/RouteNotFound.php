<?php

namespace Psalm\SymfonyPsalmPlugin\Issue;

use Psalm\CodeLocation;
use Psalm\Issue\PluginIssue;

final class RouteNotFound extends PluginIssue
{
    /**
     * @psalm-capabilities read-props
     */
    public function __construct(string $name, string $routesFile, CodeLocation $code_location)
    {
        parent::__construct(sprintf('Route "%s" not found in %s', $name, $routesFile), $code_location);
    }
}
