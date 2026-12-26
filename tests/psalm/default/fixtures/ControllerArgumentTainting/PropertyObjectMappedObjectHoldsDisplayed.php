<?php // A property of an object a mapped object holds is displayed

namespace ControllerArgumentTainting\PropertyObjectMappedObjectHoldsDisplayed;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

final class Author
{
    public function __construct(public readonly string $name, public readonly ?Author $parent = null) {}
}

final class Comment
{
    /** @param list<Author> $authors */
    public function __construct(public readonly array $authors) {}
}

final class PostController
{
    public function show(#[MapRequestPayload] Comment $comment): Response
    {
        return new Response($comment->authors[0]->name ?? ''); // error: TaintedHtml
    }
}
