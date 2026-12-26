<?php // Passing variable class does not crash the plugin

namespace Doctrine\RepositoryClassWithAttributes\PassingVariableClassNotCrashPlugin;

use Doctrine\ORM\EntityManagerInterface;

use function Psalm\Testing\assertType;

final class SomeService
{
    public function __construct(EntityManagerInterface $entityManager)
    {
        $entity = 'Psalm\SymfonyPsalmPlugin\Tests\Fixture\Doctrine\EntityWithAttributes';
        // error: MixedArgument "Argument 1 of Doctrine\ORM\EntityManagerInterface::getRepository cannot be mixed, expecting class-string"
        $repository = $entityManager->getRepository($entity::class);
        assertType('\Doctrine\ORM\EntityRepository<object>', $repository);
    }
}
