<?php // WebTestCase container can access private services

namespace TestContainerService\WebTestCaseContainerCanAccessPrivateServices;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class TestService extends WebTestCase
{
    public function testService(): void
    {
        $service = static::getContainer()->get('dummy_private_service');
        trim($service->foo());
    }
}
