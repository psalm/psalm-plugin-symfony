<?php // A template source from the request is compiled | $twig->createTemplate($source)

namespace TwigEvalTainting\TemplateSourceRequestCompiled\TwigCreateTemplateSource;

use Twig\Environment;
use Twig\Loader\ArrayLoader;

function run(Environment $twig, ArrayLoader $loader): void
{
    $source = is_string($_GET['source']) ? $_GET['source'] : '';
    $twig->createTemplate($source); // error: TaintedEval
}
