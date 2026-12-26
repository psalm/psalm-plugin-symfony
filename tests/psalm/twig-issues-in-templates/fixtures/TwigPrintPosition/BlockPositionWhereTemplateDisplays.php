<?php // A block is in the position where the template displays it

namespace TwigPrintPosition\BlockPositionWhereTemplateDisplays;

echo twig()->render('TwigPrintPosition/BlockPositionWhereTemplateDisplays/index.html.twig', ['untrusted' => $_GET['untrusted']]);
