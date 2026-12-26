<?php // The client chooses a header through the json() shortcut of a controller

namespace HeaderTainting\ClientChoosesHeaderThroughJsonShortcut;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ExportController extends AbstractController
{
    public function __invoke(Request $request): Response
    {
        return $this->json([], 200, ['Content-Type' => (string) $request->query->get('type')]); // error: TaintedHeader
    }
}
