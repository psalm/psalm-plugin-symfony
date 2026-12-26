<?php // A live prop synchronized with the query string is displayed

namespace LiveComponentTainting\LivePropSynchronizedQueryStringDisplayed;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

#[AsLiveComponent]
final class Search
{
    #[LiveProp(url: true)]
    public string $query = '';

    public function show(): void
    {
        echo $this->query; // error: TaintedHtml, TaintedTextWithQuotes
    }
}
