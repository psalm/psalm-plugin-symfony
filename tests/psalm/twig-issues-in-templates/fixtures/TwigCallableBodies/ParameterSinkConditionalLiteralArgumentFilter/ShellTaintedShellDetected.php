<?php // A parameter whose sink is conditional on a literal argument of a filter is a sink of the taints the condition gives | shell | TaintedShell | Detected tainted shell code

namespace TwigCallableBodies\ParameterSinkConditionalLiteralArgumentFilter\ShellTaintedShellDetected;

echo twig()->render('TwigCallableBodies/ParameterSinkConditionalLiteralArgumentFilter/ShellTaintedShellDetected/index.html.twig', ['untrusted' => $_GET['untrusted']]);
