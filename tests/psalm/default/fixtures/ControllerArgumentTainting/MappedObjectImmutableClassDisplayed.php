<?php // A mapped object of an immutable class is displayed

namespace ControllerArgumentTainting\MappedObjectImmutableClassDisplayed;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

/** @psalm-immutable */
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
