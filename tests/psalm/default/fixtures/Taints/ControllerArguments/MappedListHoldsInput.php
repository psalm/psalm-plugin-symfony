<?php // The items of a list that Symfony makes from the request are tainted

// psalm-tester: requires symfony/http-kernel >=7

namespace Taints\ControllerArguments\MappedListHoldsInput;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

final class Comment
{
    public function __construct(public readonly string $text) {}
}

final class PostController
{
    /** @param list<string> $tags */
    public function strings(#[MapRequestPayload(type: 'string')] array $tags): Response
    {
        return new Response($tags[0] ?? ''); // error: TaintedHtml
    }

    /** @param list<Comment> $comments */
    public function objects(#[MapRequestPayload(type: Comment::class)] array $comments): Response
    {
        return new Response($comments[0]->text ?? ''); // error: TaintedHtml
    }
}
