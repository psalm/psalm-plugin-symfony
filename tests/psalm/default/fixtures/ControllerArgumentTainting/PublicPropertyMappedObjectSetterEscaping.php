<?php // A public property of a mapped object has a setter escaping it

namespace ControllerArgumentTainting\PublicPropertyMappedObjectSetterEscaping;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

final class Comment
{
    public string $text = '';

    public function setText(string $text): void
    {
        $this->text = htmlspecialchars($text, ENT_QUOTES);
    }
}

final class PostController
{
    public function show(#[MapRequestPayload] Comment $comment): Response
    {
        return new Response($comment->text);
    }
}
