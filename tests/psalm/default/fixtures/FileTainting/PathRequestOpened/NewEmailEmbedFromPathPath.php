<?php // A path from the request is opened | (new Email())->embedFromPath($path)

namespace FileTainting\PathRequestOpened\NewEmailEmbedFromPathPath;

use Symfony\Component\Mime\Email;

$path = is_string($_GET['path']) ? $_GET['path'] : '';
(new Email())->embedFromPath($path); // error: TaintedFile
