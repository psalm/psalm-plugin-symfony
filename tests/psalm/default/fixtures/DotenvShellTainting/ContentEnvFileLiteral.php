<?php // The content of the .env file is a literal

namespace DotenvShellTainting\ContentEnvFileLiteral;

use Symfony\Component\Dotenv\Dotenv;

final class EnvController
{
    public function __invoke(): void
    {
        (new Dotenv())->parse('NAME=$(hostname)');
    }
}
