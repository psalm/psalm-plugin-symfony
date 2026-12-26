<?php // KernelTestCase container can access private services

namespace TestContainerService\KernelTestCaseContainerCanAccessPrivate;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class TestService extends KernelTestCase
{
    public function testService(): void
    {
        $service = static::getContainer()->get('dummy_private_service');
        trim($service->foo());
    }
}
