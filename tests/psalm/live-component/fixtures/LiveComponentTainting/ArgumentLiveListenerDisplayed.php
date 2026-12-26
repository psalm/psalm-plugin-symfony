<?php // An argument of a live listener is displayed

namespace LiveComponentTainting\ArgumentLiveListenerDisplayed;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveListener;

#[AsLiveComponent]
final class Tools
{
    #[LiveListener('run')]
    public function onRun(#[LiveArg('cmd')] string $command): void
    {
        echo $command; // error: TaintedHtml, TaintedTextWithQuotes
    }
}
