<?php // The plugin can find correct repository class from entity

namespace Doctrine\RepositoryClassWithAttributes\PluginCanFindCorrectRepositoryClassEntity;

use Psalm\SymfonyPsalmPlugin\Tests\Fixture\Doctrine\EntityWithAttributes;
use Psalm\SymfonyPsalmPlugin\Tests\Fixture\Doctrine\EntityWithAttributesRepository;
use Doctrine\ORM\EntityManagerInterface;

use function Psalm\Testing\assertType;

final class SomeService
{
    public function __construct(EntityManagerInterface $entityManager)
    {
        $repository = $entityManager->getRepository(EntityWithAttributes::class);
        assertType('EntityWithAttributesRepository', $repository);
    }
}
