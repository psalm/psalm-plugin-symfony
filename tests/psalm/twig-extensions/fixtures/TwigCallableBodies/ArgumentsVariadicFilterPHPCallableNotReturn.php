<?php // The arguments of a variadic filter whose PHP callable does not return them are not displayed

namespace TwigCallableBodies\ArgumentsVariadicFilterPHPCallableNotReturn;

echo twig()->render('TwigCallableBodies/ArgumentsVariadicFilterPHPCallableNotReturn/index.html.twig', ['untrusted' => $_GET['untrusted']]);
