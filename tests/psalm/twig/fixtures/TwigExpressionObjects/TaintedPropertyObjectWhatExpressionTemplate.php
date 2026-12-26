<?php // A tainted property of an object of what an expression of the template gives is displayed with only the raw filter

namespace TwigExpressionObjects\TaintedPropertyObjectWhatExpressionTemplate;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/SetDMergeOUserDONameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/SetDOUserDONameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/OUserONameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/UsersFirstNameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/SetUUsersLastUNameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/UsersReverse0NameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/UUsersSlice01UNameRawEndfor/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/UUsersMergeUNameRawEndfor/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/UUsersSortUNameRawEndfor/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/RowUsersBatch2URowUNameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/MaxUsersNameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/UsersUserNullNameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/MissingUserNameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/UserTitleNameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/MissingDefaultUserNameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/SetUUsersUserNullUNameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/ContextUserNameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/IncludePartHtmlTwigData/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/IncludePartHtmlTwigDataMerge/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/IncludePartHtmlTwigTitleUser/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/IncludePartHtmlTwigGivenUsers/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedPropertyObjectWhatExpressionTemplate/MacroShowGivenGivenNameRaw/index.html.twig', ['user' => $user, 'users' => [$user], 'title' => 'literal', 'data' => ['given' => $user]]);
