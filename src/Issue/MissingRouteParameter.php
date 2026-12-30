<?php

namespace Psalm\SymfonyPsalmPlugin\Issue;

use Psalm\CodeLocation;
use Psalm\Issue\PluginIssue;

final class MissingRouteParameter extends PluginIssue
{
    /**
     * @param array<string> $parameters
     *
     * @psalm-capabilities read-props
     */
    public function __construct(string $route, array $parameters, string $routesFile, CodeLocation $code_location)
    {
        parent::__construct(
            sprintf('Missing mandatory parameters "%s" of route "%s" in %s', implode('", "', $parameters), $route, $routesFile),
            $code_location,
        );
    }
}
