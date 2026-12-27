<?php // An entity has to be named by its class and not by a string such as AppBundle:Entity

namespace Doctrine\RepositoryStringShortcutIsReported;

use Doctrine\ORM\EntityManagerInterface;
use Psalm\SymfonyPsalmPlugin\Tests\Fixture\Doctrine\Foo;

function test(EntityManagerInterface $entityManager): void
{
    // error: RepositoryStringShortcut "Use Entity::class syntax instead"
    // error: ArgumentTypeCoercion, UndefinedClass
    $entityManager->getRepository('AppBundle:Entity');

    $entityManager->getRepository(Foo::class);
    $className = Foo::class;
    $entityManager->getRepository($className);
}
