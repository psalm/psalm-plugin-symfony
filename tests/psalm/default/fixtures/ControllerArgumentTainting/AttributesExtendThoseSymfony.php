<?php // The attributes extend those of Symfony

namespace ControllerArgumentTainting\AttributesExtendThoseSymfony;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[\Attribute(\Attribute::TARGET_METHOD)]
final class PostRoute extends Route {}

#[\Attribute(\Attribute::TARGET_PARAMETER)]
final class Payload extends MapRequestPayload {}

final class Comment
{
    public string $text = '';
}

final class PostController
{
    #[PostRoute('/posts/{slug}')]
    public function show(string $slug): Response
    {
        return new Response($slug); // error: TaintedHtml
    }

    public function create(#[Payload] Comment $comment): Response
    {
        return new Response($comment->text); // error: TaintedHtml
    }
}
