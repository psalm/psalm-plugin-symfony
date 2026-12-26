<?php // render() is analyzed without a crash in a project that has no templates directory

// psalm-tester: requires symfony/framework-bundle >=6

namespace AbstractController\RenderNeedsNoTemplates;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

final class Page {}

final class MyController extends AbstractController
{
    public function __invoke(Page $page): Response
    {
        return $this->render('page.html.twig', ['page' => $page]);
    }
}
