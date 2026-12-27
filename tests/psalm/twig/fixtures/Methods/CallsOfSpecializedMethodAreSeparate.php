<?php // Each call of a specialized method gives back its own argument, in a template and in PHP

namespace Methods\CallsOfSpecializedMethodAreSeparate;

/** @psalm-immutable */
final class Organization
{
    public string $id = '';

    /** @psalm-taint-specialize */
    public function urlOfSection(string $section): string
    {
        return '/organization/'.$this->id.'/'.$section;
    }
}

$organization = new Organization();

// error: TaintedHtml, TaintedTextWithQuotes
echo $organization->urlOfSection(untrusted());
echo $organization->urlOfSection('literal');
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ organization.urlOfSection(text)|raw }}', ['organization' => $organization, 'text' => untrusted()]);
echo twig()->render('{{ organization.urlOfSection("literal")|raw }}', ['organization' => $organization]);
