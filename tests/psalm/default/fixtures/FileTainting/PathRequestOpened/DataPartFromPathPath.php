<?php // A path from the request is opened | DataPart::fromPath($path)

namespace FileTainting\PathRequestOpened\DataPartFromPathPath;

use Symfony\Component\Mime\Part\DataPart;

$path = is_string($_GET['path']) ? $_GET['path'] : '';
DataPart::fromPath($path); // error: TaintedFile
