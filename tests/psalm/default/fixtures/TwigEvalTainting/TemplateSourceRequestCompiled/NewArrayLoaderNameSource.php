<?php // A template source from the request is compiled | new ArrayLoader(['name' => $source])

namespace TwigEvalTainting\TemplateSourceRequestCompiled\NewArrayLoaderNameSource;

use Twig\Environment;
use Twig\Loader\ArrayLoader;

function run(Environment $twig, ArrayLoader $loader): void
{
    $source = is_string($_GET['source']) ? $_GET['source'] : '';
    new ArrayLoader(['name' => $source]); // error: TaintedEval
}
