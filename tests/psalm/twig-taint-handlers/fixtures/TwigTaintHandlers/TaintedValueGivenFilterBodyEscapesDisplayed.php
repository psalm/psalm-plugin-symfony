<?php // A tainted value given to a filter whose body escapes it is displayed with the raw filter if a plugin says its PHP call adds the taint back

namespace TwigTaintHandlers\TaintedValueGivenFilterBodyEscapesDisplayed;

// error: TaintedHtml
echo twig()->render('TwigTaintHandlers/TaintedValueGivenFilterBodyEscapesDisplayed/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
