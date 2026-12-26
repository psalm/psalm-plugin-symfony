<?php // The live props that the browser can set are tainted

namespace LiveComponentTainting\PropsBrowserSetsAreTainted;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

final class Post
{
    public string $title = '';
    public string $slug = '';
}

#[AsLiveComponent]
final class Chat
{
    #[LiveProp(writable: true)]
    public string $message = '';

    #[LiveProp(url: true)]
    public string $query = '';

    #[LiveProp(writable: ['title'])]
    public Post $post;

    #[LiveProp]
    public string $topic = '';

    #[LiveProp(writable: true, onUpdated: 'onToneUpdated')]
    public string $tone = '';

    #[LiveAction]
    public function show(): void
    {
        echo $this->message; // error: TaintedHtml, TaintedTextWithQuotes
        // From the query string
        echo $this->query; // error: TaintedHtml, TaintedTextWithQuotes

        // Only the path of the object that is writable
        echo $this->post->title; // error: TaintedHtml, TaintedTextWithQuotes
        echo $this->post->slug;

        // Not writable: the browser sends it back with a checksum of the server
        echo $this->topic;
    }

    // The hook gets the old value, which the browser also sent
    public function onToneUpdated(string $previous): void
    {
        echo $previous; // error: TaintedHtml, TaintedTextWithQuotes
    }
}
