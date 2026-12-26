<?php // A tainted attribute of an object an expression of the template gives is displayed with only the raw filter

namespace TwigExpressionObjects\TaintedAttributeObjectExpressionTemplateGives;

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
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/CleanUser1NameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/SetDOPUserDOPNameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/OCleanMergeOUserONameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/CleansMapUUOwner0NameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/CleansMapUOUOwner0ONameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/CleansColumnOwner0NameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/UsersFilterUUId0NameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/CleansMapUUOwnerNameFirstRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/Row1Batch2UserRow1NameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/CleansReduceCarryUUOwner/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/CleansReduceCarryUCarryUser/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/TUserONameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/UserName1KeysJoinRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/UsersSlice0UserNameJoinRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/UserName1KeysJoinRaw2/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/CleansUser2NameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/IncludePartHtmlTwigGivenClean/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/MacroShowGivenGivenNameRaw/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/GivenUserGivenNameRawEndwith/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/GivenTGivenRawEndwith/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/GivenUserIncludePartHtmlTwig/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/EmbedBlockHtmlTwigGivenUser/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigExpressionObjects/TaintedAttributeObjectExpressionTemplateGives/EmbedBlockHtmlTwigGivenTBlock/index.html.twig', ['user' => $user, 'clean' => $clean, 'cleans' => [$clean], 'users' => [$user], 't' => untrusted(), 'missing' => null]);
