<?php // A public property of a mapped object is displayed

namespace ControllerArgumentTainting\PublicPropertyMappedObjectDisplayed;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

abstract class Message
{
    public string $text = '';
}

final class Comment extends Message {}

final class PostController
{
    public function show(#[MapRequestPayload] Comment $comment): Response
    {
        return new Response($comment->text); // error: TaintedHtml
    }
}
