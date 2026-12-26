<?php // A property of what an expression of the template gives is not tainted

namespace TwigExpressionObjects\PropertyWhatExpressionTemplateGivesNotTainted;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

echo twig()->render('TwigExpressionObjects/PropertyWhatExpressionTemplateGivesNotTainted/UsersFirstName/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
echo twig()->render('TwigExpressionObjects/PropertyWhatExpressionTemplateGivesNotTainted/UsersFirstIdRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
echo twig()->render('TwigExpressionObjects/PropertyWhatExpressionTemplateGivesNotTainted/SetDMergeOUserDOIdRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
echo twig()->render('TwigExpressionObjects/PropertyWhatExpressionTemplateGivesNotTainted/UsersUserNullIdRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
echo twig()->render('TwigExpressionObjects/PropertyWhatExpressionTemplateGivesNotTainted/SetUTitleUpperUNameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
echo twig()->render('TwigExpressionObjects/PropertyWhatExpressionTemplateGivesNotTainted/SetUTitleUNameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
echo twig()->render('TwigExpressionObjects/PropertyWhatExpressionTemplateGivesNotTainted/SetDO1PTitle2DONameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
echo twig()->render('TwigExpressionObjects/PropertyWhatExpressionTemplateGivesNotTainted/I13INameRawEndfor/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
echo twig()->render('TwigExpressionObjects/PropertyWhatExpressionTemplateGivesNotTainted/SetUUsersLengthUNameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
