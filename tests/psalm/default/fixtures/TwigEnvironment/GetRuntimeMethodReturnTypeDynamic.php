<?php // getRuntime method return type is dynamic

namespace TwigEnvironment\GetRuntimeMethodReturnTypeDynamic;

use Symfony\Component\Form\FormRenderer;
use Twig\Environment;

final class Foo
{
    public function foo(Environment $environment): FormRenderer
    {
        return $environment->getRuntime(FormRenderer::class);
    }
}
