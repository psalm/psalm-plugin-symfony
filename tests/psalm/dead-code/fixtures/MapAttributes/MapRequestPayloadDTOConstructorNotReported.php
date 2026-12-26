<?php // MapRequestPayload DTO constructor is not reported as unused

namespace MapAttributes\MapRequestPayloadDTOConstructorNotReported;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final class CreateUserInput
{
    public function __construct(public readonly string $name) {}
}

final class UserController
{
    #[Route('/users', methods: ['POST'])]
    public function create(#[MapRequestPayload] CreateUserInput $input): Response
    {
        return new Response(htmlspecialchars($input->name, ENT_QUOTES));
    }
}
