<?php // Input in code that runs, a PHP script or the source of a Twig template, is reported

namespace Taints\InputInCodeIsReported;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Process\PhpProcess;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

function run(Request $request, Environment $twig, ArrayLoader $loader): void
{
    $input = (string) $request->query->get('input');

    (new PhpProcess('<?php echo '.$input.';'))->mustRun(); // error: TaintedEval
    (new PhpProcess('<?php echo PHP_VERSION;'))->mustRun();
    // An environment variable is not code
    (new PhpProcess('<?php echo strlen(getenv("NAME"));'))->mustRun(null, ['NAME' => $input]);

    $twig->createTemplate($input); // error: TaintedEval
    $loader->setTemplate('name', $input); // error: TaintedEval
    new ArrayLoader(['name' => $input]); // error: TaintedEval
    // The name of a template is not code
    $loader->setTemplate($input, 'Hello');
    new ArrayLoader([$input => 'Hello']);
}
