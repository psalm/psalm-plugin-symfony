<?php // getRepository() returns the repository class that the attribute of the entity names

namespace Doctrine\GetRepositoryReturnsRepositoryOfEntity;

use Doctrine\ORM\EntityManagerInterface;
use Psalm\SymfonyPsalmPlugin\Tests\Fixture\Doctrine\EntityWithAttributes;
use Psalm\SymfonyPsalmPlugin\Tests\Fixture\Doctrine\EntityWithAttributesRepository;

use function Psalm\Testing\assertType;

function test(EntityManagerInterface $entityManager): void
{
    assertType('EntityWithAttributesRepository', $entityManager->getRepository(EntityWithAttributes::class));

    // The class of an expression is not known
    $entity = 'Psalm\SymfonyPsalmPlugin\Tests\Fixture\Doctrine\EntityWithAttributes';
    // error: MixedArgument "Argument 1 of Doctrine\ORM\EntityManagerInterface::getRepository cannot be mixed, expecting class-string"
    assertType('\Doctrine\ORM\EntityRepository<object>', $entityManager->getRepository($entity::class));
}
