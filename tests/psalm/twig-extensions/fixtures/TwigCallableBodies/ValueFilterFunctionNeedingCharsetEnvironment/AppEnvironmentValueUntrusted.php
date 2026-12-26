<?php // The value a filter or a function needing the charset, the environment or the context is given, and its arguments, go to the parameters following those Twig gives first, which do not return them | app_environment(value = untrusted, suffix = 'suffix')

namespace TwigCallableBodies\ValueFilterFunctionNeedingCharsetEnvironment\AppEnvironmentValueUntrusted;

echo twig()->render('TwigCallableBodies/ValueFilterFunctionNeedingCharsetEnvironment/AppEnvironmentValueUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted']]);
