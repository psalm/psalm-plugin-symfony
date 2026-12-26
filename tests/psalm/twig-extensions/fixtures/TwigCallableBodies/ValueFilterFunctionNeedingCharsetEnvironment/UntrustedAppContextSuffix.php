<?php // The value a filter or a function needing the charset, the environment or the context is given, and its arguments, go to the parameters following those Twig gives first, which do not return them | untrusted|app_context('suffix')

namespace TwigCallableBodies\ValueFilterFunctionNeedingCharsetEnvironment\UntrustedAppContextSuffix;

echo twig()->render('TwigCallableBodies/ValueFilterFunctionNeedingCharsetEnvironment/UntrustedAppContextSuffix/index.html.twig', ['untrusted' => $_GET['untrusted']]);
