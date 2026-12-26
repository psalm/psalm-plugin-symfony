<?php // getRuntime() returns an object of the given class

namespace TwigEnvironment;

use Symfony\Component\Form\FormRenderer;
use Twig\Environment;

use function Psalm\Testing\assertType;

function test(Environment $environment): void
{
    assertType('FormRenderer', $environment->getRuntime(FormRenderer::class));
}
