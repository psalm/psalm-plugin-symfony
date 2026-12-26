<?php // What a setter of a mapped object is given is displayed

namespace ControllerArgumentTainting\WhatSetterMappedObjectGivenDisplayed;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

final class Comment
{
    private string $text = '';

    public function setText(string $text): void
    {
        $this->text = $text;
    }

    public function getText(): string
    {
        return $this->text;
    }
}

final class PostController
{
    public function show(#[MapRequestPayload] Comment $comment): Response
    {
        return new Response($comment->getText()); // error: TaintedHtml
    }
}
