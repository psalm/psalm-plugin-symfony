<?php // An attribute the attribute provider gives nothing for is displayed with only the raw filter

namespace TwigMagicAttributes\AttributeAttributeProviderGivesNothing;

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
}

$doc = new Doc();
$doc->set(untrusted());
echo twig()->render('TwigMagicAttributes/AttributeAttributeProviderGivesNothing/index.html.twig', ['doc' => $doc]);
