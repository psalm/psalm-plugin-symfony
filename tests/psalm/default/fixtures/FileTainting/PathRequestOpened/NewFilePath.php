<?php // A path from the request is opened | new File($path)

namespace FileTainting\PathRequestOpened\NewFilePath;

use Symfony\Component\Mime\Part\File;

$path = is_string($_GET['path']) ? $_GET['path'] : '';
new File($path); // error: TaintedFile
