<?php // A method that is not public does not hide the getter of its attribute | private | page.title()

namespace TwigMagicAttributes\MethodNotPublicNotHideGetterAttribute\PrivatePageTitle2;

/** @psalm-api */
final class Page
{
    private string $value = '';

    public function set(string $value): void
    {
        $this->value = $value;
    }

    public function getTitle(): string
    {
        return $this->title();
    }

    private function title(): string
    {
        return $this->value;
    }
}

$page = new Page();
$page->set(untrusted());
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigMagicAttributes/MethodNotPublicNotHideGetterAttribute/PrivatePageTitle2/index.html.twig', ['page' => $page]);
