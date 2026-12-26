<?php // DTO of an unused controller method is reported as unused

namespace MapAttributes\DTOUnusedControllerMethodReportedUnused;

use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

// error: UnusedClass "Class MapAttributes\DTOUnusedControllerMethodReportedUnused\Input is never used"
final class Input
{
    public function __construct(public readonly string $name) {}
}

final class Controller
{
    // error: PossiblyUnusedMethod "Cannot find any calls to method MapAttributes\DTOUnusedControllerMethodReportedUnused\Controller::notRouted"
    public function notRouted(#[MapRequestPayload] Input $input): string
    {
        return $input->name;
    }
}

function test(): Controller
{
    return new Controller();
}
