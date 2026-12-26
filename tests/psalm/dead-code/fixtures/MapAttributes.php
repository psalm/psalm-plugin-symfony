<?php // Symfony constructs the objects that a controller takes from the request, and those that their properties hold

namespace MapAttributes;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final class Query
{
    public function __construct(public readonly string $q = '') {}
}

final class Payload
{
    public function __construct(
        public readonly Address $address,
        // The same class again must not make an endless loop
        public readonly ?Payload $previous = null,
    ) {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method MapAttributes\Payload::unused"
    public function unused(): void {}
}

final class Address
{
    public function __construct(public readonly string $city) {}
}

// error: UnusedClass "Class MapAttributes\PayloadOfUnusedMethod is never used"
final class PayloadOfUnusedMethod
{
    public function __construct(public readonly string $name) {}
}

final class MyController
{
    #[Route('/query')]
    public function query(#[MapQueryString] Query $query): Response
    {
        return new Response(htmlspecialchars($query->q, ENT_QUOTES));
    }

    #[Route('/payload', methods: ['POST'])]
    public function payload(#[MapRequestPayload] Payload $payload): Response
    {
        return new Response(null === $payload->previous ? htmlspecialchars($payload->address->city, ENT_QUOTES) : '');
    }

    // error: PossiblyUnusedMethod "Cannot find any calls to method MapAttributes\MyController::withoutRoute"
    public function withoutRoute(#[MapRequestPayload] PayloadOfUnusedMethod $payload): string
    {
        return $payload->name;
    }
}
