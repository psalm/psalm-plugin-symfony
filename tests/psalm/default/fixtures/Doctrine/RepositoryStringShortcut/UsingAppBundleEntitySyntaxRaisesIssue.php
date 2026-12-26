<?php // Asserting using 'AppBundle:Entity' syntax raises issue

namespace Doctrine\RepositoryStringShortcut\UsingAppBundleEntitySyntaxRaisesIssue;

use Doctrine\ORM\EntityManagerInterface;

final class SomeService
{
    public function __construct(EntityManagerInterface $entityManager)
    {
        // error: RepositoryStringShortcut "Use Entity::class syntax instead"
        $entityManager->getRepository('AppBundle:Entity');
    }
}
