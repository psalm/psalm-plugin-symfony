<?php // The value a filter or a function needing the charset, the environment or the context is given, and its arguments, go to the parameters following those Twig gives first, which do not return them | untrusted|app_charset('suffix')

namespace TwigCallableBodies\ValueFilterFunctionNeedingCharsetEnvironment\UntrustedAppCharsetSuffix;

echo twig()->render('TwigCallableBodies/ValueFilterFunctionNeedingCharsetEnvironment/UntrustedAppCharsetSuffix/index.html.twig', ['untrusted' => $_GET['untrusted']]);
