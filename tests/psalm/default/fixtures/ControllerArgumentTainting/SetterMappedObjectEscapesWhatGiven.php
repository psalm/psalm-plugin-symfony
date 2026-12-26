<?php // A setter of a mapped object escapes what it is given

namespace ControllerArgumentTainting\SetterMappedObjectEscapesWhatGiven;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

final class Comment
{
    private string $text = '';

    public function setText(string $text): void
    {
        $this->text = htmlspecialchars($text, ENT_QUOTES);
    }

    public function getText(): string
    {
        return $this->text;
    }
}

final class PostController
{
    public function show(#[MapRequestPayload] Comment $comment): Response
    {
        return new Response($comment->getText());
    }
}
