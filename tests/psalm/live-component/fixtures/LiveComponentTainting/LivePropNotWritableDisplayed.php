<?php // A live prop that is not writable is displayed

namespace LiveComponentTainting\LivePropNotWritableDisplayed;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

#[AsLiveComponent]
final class Chat
{
    #[LiveProp]
    public string $message = '';

    #[LiveAction]
    public function submit(): void
    {
        echo $this->message;
    }
}
