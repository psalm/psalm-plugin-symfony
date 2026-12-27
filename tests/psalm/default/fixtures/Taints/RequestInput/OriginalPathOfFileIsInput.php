<?php // The path that the client gives an uploaded file is input, and so is still its name

// psalm-tester: requires symfony/http-foundation >=7

namespace Taints\RequestInput\OriginalPathOfFileIsInput;

use Symfony\Component\HttpFoundation\File\UploadedFile;

function delete(UploadedFile $file): void
{
    unlink('/var/uploads/'.$file->getClientOriginalPath()); // error: TaintedFile
    unlink('/var/uploads/'.$file->getClientOriginalName()); // error: TaintedFile
}
