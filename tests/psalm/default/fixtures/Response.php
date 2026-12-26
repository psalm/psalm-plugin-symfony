<?php // The status texts of a response are strings

namespace Response;

use Symfony\Component\HttpFoundation\Response;

use function Psalm\Testing\assertType;

assertType('string', Response::$statusTexts[Response::HTTP_INTERNAL_SERVER_ERROR]);
