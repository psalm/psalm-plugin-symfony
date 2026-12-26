<?php // A public method hides the getter of its attribute

namespace TwigMagicAttributes\PublicMethodHidesGetterAttribute;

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
        return $this->value;
    }

    public function title(): string
    {
        return 'literal';
    }
}

$page = new Page();
$page->set(untrusted());
echo twig()->render('TwigMagicAttributes/PublicMethodHidesGetterAttribute/index.html.twig', ['page' => $page]);
