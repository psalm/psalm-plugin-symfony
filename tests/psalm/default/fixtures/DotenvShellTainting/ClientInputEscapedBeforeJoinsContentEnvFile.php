<?php // The client input is escaped before it joins the content of the .env file

namespace DotenvShellTainting\ClientInputEscapedBeforeJoinsContentEnvFile;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Dotenv\Dotenv;

final class EnvController
{
    public function __invoke(Request $request): void
    {
        (new Dotenv())->parse('NAME='.escapeshellarg((string) $request->query->get('name')));
    }
}
