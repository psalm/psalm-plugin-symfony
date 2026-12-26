<?php // What the client says about an uploaded file is used as a path | getClientOriginalPath

// psalm-tester: requires symfony/http-foundation >=7

namespace UploadedFileOriginalPathTainting\WhatClientSaysAboutUploadedFileUsedPath\GetClientOriginalPath;

use Symfony\Component\HttpFoundation\File\UploadedFile;

final class UploadController
{
    public function __invoke(UploadedFile $file): void
    {
        unlink('/var/uploads/' . $file->getClientOriginalPath()); // error: TaintedFile
    }
}
