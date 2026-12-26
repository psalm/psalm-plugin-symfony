<?php // The client chooses the PHP script

namespace PhpProcessEvalTainting\ClientChoosesPHPScript;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Process\PhpProcess;

final class ScriptController
{
    public function __invoke(Request $request): void
    {
        (new PhpProcess('<?php echo '.(string) $request->query->get('expression').';'))->mustRun(); // error: TaintedEval
    }
}
