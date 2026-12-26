<?php // The PHP script is a literal

namespace PhpProcessEvalTainting\PHPScriptLiteral;

use Symfony\Component\Process\PhpProcess;

final class ScriptController
{
    public function __invoke(): void
    {
        (new PhpProcess('<?php echo PHP_VERSION;'))->mustRun();
    }
}
