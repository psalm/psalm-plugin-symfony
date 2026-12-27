<?php // A method that a later version of Symfony added is still unknown before it, although the plugin has a stub for it

// psalm-tester: requires symfony/framework-bundle ^6

namespace MethodsOfLaterVersions;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Process\Messenger\RunProcessMessage;

function symfony71(UploadedFile $file): void
{
    // error: UndefinedMethod "Method Symfony\Component\HttpFoundation\File\UploadedFile::getClientOriginalPath does not exist"
    $file->getClientOriginalPath();
}

function symfony73(): void
{
    // error: UndefinedMethod "Method Symfony\Component\Process\Messenger\RunProcessMessage::fromshellcommandline does not exist"
    RunProcessMessage::fromShellCommandline('ls');
}
