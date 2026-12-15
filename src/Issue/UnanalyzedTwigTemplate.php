<?php

namespace Psalm\SymfonyPsalmPlugin\Issue;

use Psalm\CodeLocation;
use Psalm\Issue\PluginIssue;
use Psalm\Issue\SecurityIssue;

final class UnanalyzedTwigTemplate extends PluginIssue implements SecurityIssue
{
    /**
     * @psalm-capabilities read-props
     */
    public function __construct(string $error, CodeLocation $code_location)
    {
        parent::__construct(\sprintf('The taints of the Twig template are not analyzed: %s', $error), $code_location);
    }
}
