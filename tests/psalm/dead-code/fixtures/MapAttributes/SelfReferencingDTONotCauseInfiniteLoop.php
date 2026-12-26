<?php // Self-Referencing DTO does not cause infinite loop

namespace MapAttributes\SelfReferencingDTONotCauseInfiniteLoop;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final class Node
{
    public function __construct(
        public string $name = '',
        public ?Node $parent = null
    ) {}

    public function __toString(): string
    {
        return $this->name;
    }

    // error: PossiblyUnusedMethod "Cannot find any calls to method MapAttributes\SelfReferencingDTONotCauseInfiniteLoop\Node::unused"
    public function unused(): void {}
}

final class UserController
{
    #[Route('/foo', methods: ['POST'])]
    public function create(#[MapRequestPayload] Node $node): Response
    {
        return new Response(htmlspecialchars((string) $node->parent, ENT_QUOTES));
    }
    // error: PossiblyUnusedMethod "Cannot find any calls to method MapAttributes\SelfReferencingDTONotCauseInfiniteLoop\UserController::unused"
    public function unused(): void {}
}
