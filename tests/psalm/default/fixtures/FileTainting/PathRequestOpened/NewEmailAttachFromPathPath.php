<?php // A path from the request is opened | (new Email())->attachFromPath($path)

namespace FileTainting\PathRequestOpened\NewEmailAttachFromPathPath;

use Symfony\Component\Mime\Email;

$path = is_string($_GET['path']) ? $_GET['path'] : '';
(new Email())->attachFromPath($path); // error: TaintedFile
