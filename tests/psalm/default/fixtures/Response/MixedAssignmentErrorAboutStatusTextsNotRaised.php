<?php // MixedAssignment error about $statusTexts is not raised

namespace Response\MixedAssignmentErrorAboutStatusTextsNotRaised;

use Symfony\Component\HttpFoundation\Response;

$message = Response::$statusTexts[Response::HTTP_INTERNAL_SERVER_ERROR];
