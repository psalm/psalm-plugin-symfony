<?php // A tainted property of an object parameter unpacked into the arguments of a macro is displayed with only the raw filter by the macro

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectParameterUnpackedInto;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectParameterUnpackedInto/index.html.twig', ['user' => $user]);
