<?php // A shortcut notation string is left unchanged

namespace PsalterFixtures\RepositoryShortcut;

use Doctrine\ORM\EntityManagerInterface;

final class SomeService
{
  public function __construct(EntityManagerInterface $entityManager)
  {
    $entityManager->getRepository('AppBundle:Entity');
  }
}
