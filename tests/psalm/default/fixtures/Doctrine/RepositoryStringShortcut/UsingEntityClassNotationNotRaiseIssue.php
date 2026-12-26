<?php // Asserting using 'Entity::class' notation does not raise issue

namespace Doctrine\RepositoryStringShortcut\UsingEntityClassNotationNotRaiseIssue;

use Doctrine\ORM\EntityManagerInterface;
use Psalm\SymfonyPsalmPlugin\Tests\Fixture\Doctrine\Foo;

final class SomeService
{
    public function __construct(EntityManagerInterface $entityManager)
    {
        $entityManager->getRepository(Foo::class);
    }
}
