<?php // The first key read of an array of the template is not an attribute of an object

namespace TwigExpressionObjects\FirstKeyReadArrayTemplateNotAttributeObject;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

/** @psalm-api */
final class Title { public string $name = ''; public ?User $owner = null; }
$clean = new Title();
$clean->owner = $user;
echo twig()->render('TwigExpressionObjects/FirstKeyReadArrayTemplateNotAttributeObject/SetONameUTNameUUserNameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/FirstKeyReadArrayTemplateNotAttributeObject/MacroShowGivenGivenNameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/FirstKeyReadArrayTemplateNotAttributeObject/ONameMissingUUserONameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/FirstKeyReadArrayTemplateNotAttributeObject/UUserMergeNameNameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
