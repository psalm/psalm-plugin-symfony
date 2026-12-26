<?php // Input in the path of a file that Symfony opens is reported

namespace Taints\InputInFilePathIsReported;

use Symfony\Component\Finder\Finder;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\File;

$path = is_string($_GET['path']) ? $_GET['path'] : '';

DataPart::fromPath($path); // error: TaintedFile
(new Email())->attachFromPath($path); // error: TaintedFile
(new Email())->embedFromPath($path); // error: TaintedFile
new File($path); // error: TaintedFile
(new Finder())->in([$path]); // error: TaintedFile
(new Finder())->in($path); // error: TaintedFile
