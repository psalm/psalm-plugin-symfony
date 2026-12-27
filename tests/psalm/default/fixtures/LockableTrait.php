<?php // The property of LockableTrait needs no initialization in the constructor

namespace LockableTrait;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\LockableTrait;

final class MyCommand extends Command
{
    use LockableTrait;
}
