<?php // PropertyNotSetInConstructor error about $container is not raised

// psalm-tester: requires symfony/framework-bundle >=6

namespace AbstractController\PropertyNotSetInConstructorErrorAbout;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

final class MyController extends AbstractController
{
    public function __construct() {}
}
