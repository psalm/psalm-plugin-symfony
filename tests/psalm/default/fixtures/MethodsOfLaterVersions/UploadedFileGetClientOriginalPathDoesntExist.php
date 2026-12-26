<?php // UploadedFile::getClientOriginalPath() doesn't exist before Symfony 7.1

// psalm-tester: requires symfony/framework-bundle ^6

namespace MethodsOfLaterVersions\UploadedFileGetClientOriginalPathDoesntExist;

use Symfony\Component\HttpFoundation\File\UploadedFile;

function path(UploadedFile $file): void
{
    // error: UndefinedMethod "Method Symfony\Component\HttpFoundation\File\UploadedFile::getClientOriginalPath does not exist"
    $file->getClientOriginalPath();
}
