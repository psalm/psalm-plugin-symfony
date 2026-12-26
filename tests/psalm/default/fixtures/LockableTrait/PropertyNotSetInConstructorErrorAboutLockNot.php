<?php // PropertyNotSetInConstructor error about $lock is not raised

namespace LockableTrait\PropertyNotSetInConstructorErrorAboutLockNot;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\LockableTrait;

final class MyCommand extends Command
{
    use LockableTrait;
}
