<?php // An object of a mapped list is displayed

// psalm-tester: requires symfony/http-kernel >=7

namespace ControllerArgumentTaintingSymfony7\ObjectMappedListDisplayed;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

final class Comment
{
    public function __construct(public readonly string $text) {}
}

final class PostController
{
    /** @param list<Comment> $comments */
    public function show(#[MapRequestPayload(type: Comment::class)] array $comments): Response
    {
        return new Response($comments[0]->text ?? ''); // error: TaintedHtml
    }
}
