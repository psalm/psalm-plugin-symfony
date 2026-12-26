<?php // RunProcessMessage::fromShellCommandline() doesn't exist before Symfony 7.3

// psalm-tester: requires symfony/framework-bundle ^6

namespace MethodsOfLaterVersions\RunProcessMessageFromShellCommandlineDoesnt;

use Symfony\Component\Process\Messenger\RunProcessMessage;

// error: UndefinedMethod "Method Symfony\Component\Process\Messenger\RunProcessMessage::fromshellcommandline does not exist"
RunProcessMessage::fromShellCommandline('ls');
