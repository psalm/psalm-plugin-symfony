<?php // Variables outside with only and embed only are not visible inside

namespace TwigExpressionObjects\VariablesOutsideEmbedNotVisibleInside;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

echo twig()->render('TwigExpressionObjects/VariablesOutsideEmbedNotVisibleInside/SafeUserNameRawEndwith/index.html.twig', ['user' => $user, 'text' => untrusted()]);
echo twig()->render('TwigExpressionObjects/VariablesOutsideEmbedNotVisibleInside/SafeTextRawEndwith/index.html.twig', ['user' => $user, 'text' => untrusted()]);
echo twig()->render('TwigExpressionObjects/VariablesOutsideEmbedNotVisibleInside/EmbedBlockHtmlTwigSafeBlock/index.html.twig', ['user' => $user, 'text' => untrusted()]);
echo twig()->render('TwigExpressionObjects/VariablesOutsideEmbedNotVisibleInside/EmbedBlockHtmlTwigSafeBlockBody/index.html.twig', ['user' => $user, 'text' => untrusted()]);
