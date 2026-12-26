<?php // Properties of a mapped object the serializer ignores are displayed

namespace ControllerArgumentTainting\PropertiesMappedObjectSerializerIgnores;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Serializer\Attribute\Ignore;

final class Comment
{
    #[Ignore]
    public string $state = 'new';

    public function __construct(#[Ignore] public readonly string $ip = '') {}
}

final class PostController
{
    public function show(#[MapRequestPayload] Comment $comment): Response
    {
        return new Response($comment->state.$comment->ip);
    }
}
