<?php // The other methods of Dotenv keep their types

namespace DotenvShellTainting\OtherMethodsDotenvKeepTypes;

use Symfony\Component\Dotenv\Dotenv;

$dotenv = (new Dotenv('APP_ENV'))->usePutenv();
$dotenv->populate($dotenv->parse('NAME=value'));
