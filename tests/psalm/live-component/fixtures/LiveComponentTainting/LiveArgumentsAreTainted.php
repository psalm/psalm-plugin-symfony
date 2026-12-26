<?php // The arguments that the browser gives the actions and the listeners of a live component are tainted

namespace LiveComponentTainting\LiveArgumentsAreTainted;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveListener;

#[AsLiveComponent]
final class Tools
{
    #[LiveAction]
    public function run(#[LiveArg] string $command, string $notFromBrowser = ''): void
    {
        echo $command; // error: TaintedHtml, TaintedTextWithQuotes
        echo $notFromBrowser;
    }

    #[LiveListener('run')]
    public function onRun(#[LiveArg('cmd')] string $command): void
    {
        echo $command; // error: TaintedHtml, TaintedTextWithQuotes
    }
}
