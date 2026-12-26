<?php // A writable live prop is displayed

namespace LiveComponentTainting\WritableLivePropDisplayed;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

#[AsLiveComponent]
final class Chat
{
    #[LiveProp(writable: true)]
    public string $message = '';

    #[LiveAction]
    public function submit(): void
    {
        echo $this->message; // error: TaintedHtml, TaintedTextWithQuotes
    }
}
