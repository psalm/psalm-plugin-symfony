<?php // An attribute of what an expression of the template gives is not that of another class

namespace TwigExpressionObjects\AttributeWhatExpressionTemplateGivesNot;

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
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/OCleanONameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/SetDOCleanUUserDONameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/CleanUser0NameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/SetDOPCleanDOPNameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/UUserMergeOCleanONameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/OUserMergeOCleanONameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/CleansMapUU0NameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/CleansSlice010NameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/CleansFilterUUName0NameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/CleansFindUUNameNameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/RowCleansBatch2CleanURowUName/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/UCleanUNameRawEndfor/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/UserCleanMissingNameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/MissingCleanNameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/CleanMissingNameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/MissingDefaultCleanNameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/CleansReduceCarryUUCleanName/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/MaxCleansNameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/ContextCleanNameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/IncludePartHtmlTwigGivenName/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/IncludePartHtmlTwigGivenUser/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/IncludePartHtmlTwigMissing/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/MacroShowGivenGivenNameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
echo twig()->render('TwigExpressionObjects/AttributeWhatExpressionTemplateGivesNot/MacroShowGivenGivenVNameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
