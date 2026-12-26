<?php // A template name from the request is not compiled

namespace TwigEvalTainting\TemplateNameRequestNotCompiled;

use Twig\Loader\ArrayLoader;

function run(ArrayLoader $loader): void
{
    $name = is_string($_GET['name']) ? $_GET['name'] : '';
    $loader->setTemplate($name, 'Hello');
}
