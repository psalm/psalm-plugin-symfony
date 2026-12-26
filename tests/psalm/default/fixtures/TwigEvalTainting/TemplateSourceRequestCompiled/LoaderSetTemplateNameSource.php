<?php // A template source from the request is compiled | $loader->setTemplate('name', $source)

namespace TwigEvalTainting\TemplateSourceRequestCompiled\LoaderSetTemplateNameSource;

use Twig\Environment;
use Twig\Loader\ArrayLoader;

function run(Environment $twig, ArrayLoader $loader): void
{
    $source = is_string($_GET['source']) ? $_GET['source'] : '';
    $loader->setTemplate('name', $source); // error: TaintedEval
}
