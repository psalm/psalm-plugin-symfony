<?php // The class gets a leading backslash when an import shadows its namespace

namespace PsalterFixtures\RepositoryShadowedNamespace;

use Doctrine\ORM\EntityManagerInterface;
use Psalm\SymfonyPsalmPlugin\Tests\Fixture\Doctrine as Entity;

final class SomeService
{
  public function __construct(EntityManagerInterface $entityManager, \PsalterFixtures\RepositoryShadowedNamespace\Entity\Invoice $invoice)
  {
    $entityManager->getRepository(\PsalterFixtures\RepositoryShadowedNamespace\Entity\Invoice::class);
  }
}
