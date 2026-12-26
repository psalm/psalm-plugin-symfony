<?php // A parameter whose sink is conditional on a literal argument of a filter is a sink of the taints the condition gives | sql | TaintedSql | Detected tainted SQL

namespace TwigCallableBodies\ParameterSinkConditionalLiteralArgumentFilter\SqlTaintedSqlDetectedTainted;

echo twig()->render('TwigCallableBodies/ParameterSinkConditionalLiteralArgumentFilter/SqlTaintedSqlDetectedTainted/index.html.twig', ['untrusted' => $_GET['untrusted']]);
