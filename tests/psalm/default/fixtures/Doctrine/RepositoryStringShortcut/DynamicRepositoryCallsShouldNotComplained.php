<?php // Dynamic repository calls should not be complained

namespace Doctrine\RepositoryStringShortcut\DynamicRepositoryCallsShouldNotComplained;

use Doctrine\ORM\EntityManagerInterface;
use Psalm\SymfonyPsalmPlugin\Tests\Fixture\Doctrine\Foo;

final class SomeService
{
    public function __construct(EntityManagerInterface $entityManager)
    {
        $className = Foo::class;
        $entityManager->getRepository($className);
    }
}
