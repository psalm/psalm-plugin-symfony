<?php // A writable path of an object live prop is displayed, but not its other properties

namespace LiveComponentTainting\WritablePathObjectLivePropDisplayedButNot;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

final class Post
{
    public string $title = '';
    public string $slug = '';
}

#[AsLiveComponent]
final class EditPost
{
    #[LiveProp(writable: ['title'])]
    public Post $post;

    #[LiveAction]
    public function save(): void
    {
        echo $this->post->title; // error: TaintedHtml, TaintedTextWithQuotes
    }

    #[LiveAction]
    public function link(): void
    {
        echo $this->post->slug;
    }
}
