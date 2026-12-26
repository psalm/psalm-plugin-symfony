<?php // Nested DTO constructor is not reported as unused

namespace MapAttributes\NestedDTOConstructorNotReportedUnused;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final class Address
{
    public function __construct(public readonly string $city) {}
}

final class CreateUserInput
{
    public function __construct(public readonly Address $address) {}
}

final class UserController
{
    #[Route('/users', methods: ['POST'])]
    public function create(#[MapRequestPayload] CreateUserInput $input): Response
    {
        return new Response(htmlspecialchars($input->address->city, ENT_QUOTES));
    }
}
