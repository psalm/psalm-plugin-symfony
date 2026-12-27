<?php

use Twig\Environment;

/**
 * @psalm-suppress InvalidReturnType
 * @return Environment
 * @psalm-capabilities read-props
 */
function twig() {}

/** @psalm-capabilities read-globals */
function untrusted(): string
{
    return is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
}
