<?php // The container of a controller needs no initialization in the constructor

// psalm-tester: requires symfony/framework-bundle >=6

namespace AbstractController\ContainerNeedsNoInitialization;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

final class MyController extends AbstractController
{
    public function __construct() {}
}
