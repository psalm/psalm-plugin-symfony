<?php // What the client says about an uploaded file is used as a path | getClientOriginalName

// psalm-tester: requires symfony/http-foundation >=7

namespace UploadedFileOriginalPathTainting\WhatClientSaysAboutUploadedFileUsedPath\GetClientOriginalName;

use Symfony\Component\HttpFoundation\File\UploadedFile;

final class UploadController
{
    public function __invoke(UploadedFile $file): void
    {
        unlink('/var/uploads/' . $file->getClientOriginalName()); // error: TaintedFile
    }
}
