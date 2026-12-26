<?php // The argument of a private method is not given by the request

namespace ControllerArgumentTainting\ArgumentPrivateMethodNotGivenRequest;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;

final class PostController
{
    private function show(#[MapQueryParameter] string $q): Response
    {
        return new Response($q);
    }

    public function index(): Response
    {
        return $this->show('safe');
    }
}
