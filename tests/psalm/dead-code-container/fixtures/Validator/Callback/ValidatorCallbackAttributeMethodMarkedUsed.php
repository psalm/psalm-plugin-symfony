<?php // Validator callback attribute method is marked as used

namespace Validator\Callback\ValidatorCallbackAttributeMethodMarkedUsed;

use Symfony\Component\Validator\Constraints as Assert;

final class Payload
{
    #[Assert\Callback]
    public function calledByValidator(): void
    {
    }

    // error: PossiblyUnusedMethod "Cannot find any calls to method Validator\Callback\ValidatorCallbackAttributeMethodMarkedUsed\Payload::unused"
    public function unused(): void {}
}
