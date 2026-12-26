<?php // The old value an onUpdated hook of a writable live prop gets is displayed

namespace LiveComponentTainting\OldValueOnUpdatedHookWritableLivePropGets;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

#[AsLiveComponent]
final class Tools
{
    #[LiveProp(writable: true, onUpdated: 'onCommandUpdated')]
    public string $command = '';

    public function onCommandUpdated(string $previous): void
    {
        echo $previous; // error: TaintedHtml, TaintedTextWithQuotes
    }
}
