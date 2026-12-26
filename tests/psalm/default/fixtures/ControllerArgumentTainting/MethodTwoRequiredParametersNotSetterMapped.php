<?php // A method with two required parameters is not the setter of a mapped object

namespace ControllerArgumentTainting\MethodTwoRequiredParametersNotSetterMapped;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

final class Comment
{
    public string $text = '';

    public function setText(string $text, string $language): void
    {
        $this->text = htmlspecialchars($language.$text, ENT_QUOTES);
    }
}

final class PostController
{
    public function show(#[MapRequestPayload] Comment $comment): Response
    {
        return new Response($comment->text); // error: TaintedHtml
    }
}
