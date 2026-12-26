<?php // An immutable object a mapped object holds is displayed

namespace ControllerArgumentTainting\ImmutableObjectMappedObjectHoldsDisplayed;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

/** @psalm-immutable */
final class Author
{
    public function __construct(public readonly string $name) {}
}

final class Comment
{
    public function __construct(public readonly Author $author) {}
}

final class PostController
{
    public function show(#[MapRequestPayload] Comment $comment): Response
    {
        return new Response($comment->author->name); // error: TaintedHtml
    }
}
