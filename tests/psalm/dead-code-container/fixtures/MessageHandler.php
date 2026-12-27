<?php // Messenger calls the method that the tag of a handler names, or else __invoke()

namespace MessageHandler;

final class WithMethod
{
    public function handle(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method MessageHandler\WithMethod::unused"
    public function unused(): void {}
}

final class Invokable
{
    public function __invoke(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method MessageHandler\Invokable::unused"
    public function unused(): void {}
}
