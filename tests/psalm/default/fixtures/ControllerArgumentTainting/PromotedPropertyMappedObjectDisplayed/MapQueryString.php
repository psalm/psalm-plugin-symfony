<?php // A promoted property of a mapped object is displayed | MapQueryString

namespace ControllerArgumentTainting\PromotedPropertyMappedObjectDisplayed\MapQueryString;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;

final class Comment
{
    public function __construct(public readonly string $text) {}
}

final class PostController
{
    public function show(#[MapQueryString] Comment $comment): Response
    {
        return new Response($comment->text); // error: TaintedHtml
    }
}
