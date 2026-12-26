<?php // The client input reaches the PHP script only through an environment variable

namespace PhpProcessEvalTainting\ClientInputReachesPHPScriptThroughEnvironment;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Process\PhpProcess;

final class ScriptController
{
    public function __invoke(Request $request): void
    {
        (new PhpProcess('<?php echo strlen(getenv("NAME"));'))->mustRun(null, ['NAME' => (string) $request->query->get('name')]);
    }
}
