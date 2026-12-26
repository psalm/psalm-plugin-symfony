<?php // A promoted property of a mapped object is displayed | MapRequestPayload

namespace ControllerArgumentTainting\PromotedPropertyMappedObjectDisplayed\MapRequestPayload;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

final class Comment
{
    public function __construct(public readonly string $text) {}
}

final class PostController
{
    public function show(#[MapRequestPayload] Comment $comment): Response
    {
        return new Response($comment->text); // error: TaintedHtml
    }
}
