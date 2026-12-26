<?php // A fully qualified class name string is replaced with the ::class notation

namespace PsalterFixtures\RepositoryClassString;

use Doctrine\ORM\EntityManagerInterface;
use Psalm\SymfonyPsalmPlugin\Tests\Fixture\Doctrine\Foo;

final class SomeService
{
  public function __construct(EntityManagerInterface $entityManager, Foo $foo)
  {
    $entityManager->getRepository('Psalm\\SymfonyPsalmPlugin\\Tests\\Fixture\\Doctrine\\Foo');
  }
}
