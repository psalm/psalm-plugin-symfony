<?php // A property the client can't set is displayed

namespace ControllerArgumentTainting\PropertyClientCantSetDisplayed;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

final class Comment
{
    private string $state = 'new';

    public function __construct(public readonly string $text) {}

    public function getState(): string
    {
        return $this->state;
    }
}

final class PostController
{
    public function show(#[MapRequestPayload] Comment $comment): Response
    {
        return new Response($comment->getState());
    }
}
