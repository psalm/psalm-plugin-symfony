<?php // A value in an unquoted attribute value is reported

namespace TwigPrintPosition\ValueUnquotedAttributeValueReported;

echo twig()->render('TwigPrintPosition/ValueUnquotedAttributeValueReported/DivTitleUntrustedDiv/index.html.twig', ['untrusted' => $_GET['untrusted']]);
echo twig()->render('TwigPrintPosition/ValueUnquotedAttributeValueReported/ImgAltXUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted']]);
