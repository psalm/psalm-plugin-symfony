<?php // What an attribute provider gives is displayed with only the raw filter

namespace TwigMagicAttributes\WhatAttributeProviderGivesDisplayedRawFilter;

/** @psalm-api */
final class User
{
    public string $name = '';
}

/** @psalm-api */
final class Doc
{
    private string $body = '';

    public function set(string $body): void
    {
        $this->body = $body;
    }

    public function get_title(): string
    {
        return $this->body;
    }

    public function get_user(): User
    {
        return new User();
    }
}

$doc = new Doc();
$doc->set(untrusted());
$user = new User();
$user->name = untrusted();
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigMagicAttributes/WhatAttributeProviderGivesDisplayedRawFilter/DocTitle/index.html.twig', ['doc' => $doc]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigMagicAttributes/WhatAttributeProviderGivesDisplayedRawFilter/DocUserName/index.html.twig', ['doc' => $doc]);
