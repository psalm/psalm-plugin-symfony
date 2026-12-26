<?php // A path from the request is opened | (new Finder())->in([$path])

namespace FileTainting\PathRequestOpened\NewFinderPath2;

use Symfony\Component\Finder\Finder;

$path = is_string($_GET['path']) ? $_GET['path'] : '';
(new Finder())->in([$path]); // error: TaintedFile
