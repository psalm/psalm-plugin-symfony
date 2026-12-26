<?php // Validator callback class attribute method is marked as used

namespace Validator\Callback\ValidatorCallbackClassAttributeMethodMarked;

use Symfony\Component\Validator\Constraints as Assert;

#[Assert\Callback('validate')]
#[Assert\Callback(callback: 'validateNamed')]
final class Payload
{
    public function validate(): void {}
    public function validateNamed(): void {}
    // error: PossiblyUnusedMethod "Cannot find any calls to method Validator\Callback\ValidatorCallbackClassAttributeMethodMarked\Payload::unused"
    public function unused(): void {}
}

function test(\Symfony\Component\Validator\Validator\ValidatorInterface $validator): void
{
    $validator->validate(new Payload());
}
