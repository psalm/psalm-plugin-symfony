<?php // What an adder of a mapped object is given is displayed

namespace ControllerArgumentTainting\WhatAdderMappedObjectGivenDisplayed;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

final class Comment
{
    /** @var list<string> */
    private array $tags = [];

    public function addTag(string $tag): void
    {
        $this->tags[] = $tag;
    }

    public function removeTag(string $tag): void
    {
        $this->tags = array_values(array_diff($this->tags, [$tag]));
    }

    /** @return list<string> */
    public function getTags(): array
    {
        return $this->tags;
    }
}

final class PostController
{
    public function show(#[MapRequestPayload] Comment $comment): Response
    {
        return new Response($comment->getTags()[0] ?? ''); // error: TaintedHtml
    }
}
