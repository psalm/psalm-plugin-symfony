<?php // The container of a test may give private services

namespace TestContainerService;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

use function Psalm\Testing\assertType;

final class KernelTest extends KernelTestCase
{
    public function test(): void
    {
        assertType('\Psalm\SymfonyPsalmPlugin\Tests\Fixture\DummyPrivateService', static::getContainer()->get('dummy_private_service'));
    }
}

final class WebTest extends WebTestCase
{
    public function test(): void
    {
        assertType('\Psalm\SymfonyPsalmPlugin\Tests\Fixture\DummyPrivateService', static::getContainer()->get('dummy_private_service'));
    }
}
