<?php // A template name from the request given to an array loader is not compiled

namespace TwigEvalTainting\TemplateNameRequestGivenArrayLoaderNot;

use Twig\Loader\ArrayLoader;

function run(): ArrayLoader
{
    $name = is_string($_GET['name']) ? $_GET['name'] : '';

    return new ArrayLoader([$name => 'Hello']);
}
