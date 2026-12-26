<?php // The client chooses the content of the .env file, whose commands run in a shell

namespace DotenvShellTainting\ClientChoosesContentEnvFileCommandsRunShell;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Dotenv\Dotenv;

final class EnvController
{
    public function __invoke(Request $request): void
    {
        (new Dotenv())->parse((string) $request->query->get('env')); // error: TaintedShell
    }
}
