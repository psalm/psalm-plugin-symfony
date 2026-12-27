<?php // The validator calls the methods with the Callback attribute, and those that the attribute of a class names

namespace ValidatorCallback;

use Symfony\Component\Validator\Constraints as Assert;

final class MethodAttribute
{
    #[Assert\Callback]
    public function validate(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method ValidatorCallback\MethodAttribute::unused"
    public function unused(): void {}
}

#[Assert\Callback('validate')]
#[Assert\Callback(callback: 'validateNamed')]
final class ClassAttribute
{
    public function validate(): void {}
    public function validateNamed(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method ValidatorCallback\ClassAttribute::unused"
    public function unused(): void {}
}
