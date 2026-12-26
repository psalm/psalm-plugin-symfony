<?php // A value starting an unquoted URL is reported for both

namespace TwigPrintPosition\ValueStartingUnquotedURLReportedBoth;

echo twig()->render('TwigPrintPosition/ValueStartingUnquotedURLReportedBoth/index.html.twig', ['untrusted' => $_GET['untrusted']]);
