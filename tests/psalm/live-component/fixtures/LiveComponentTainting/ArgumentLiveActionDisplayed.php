<?php // An argument of a live action is displayed

namespace LiveComponentTainting\ArgumentLiveActionDisplayed;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;

#[AsLiveComponent]
final class Tools
{
    #[LiveAction]
    public function run(#[LiveArg] string $command, string $unrelated = ''): void
    {
        echo $unrelated;
        echo $command; // error: TaintedHtml, TaintedTextWithQuotes
    }
}
