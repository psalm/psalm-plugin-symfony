<?php // Twig calls title() rather than getTitle() for the attribute `title`, but only if title() is public

namespace Methods\PublicMethodHidesGetter;

final class PublicTitle
{
    public function getTitle(): string { return untrusted(); }
    public function title(): string { return 'literal'; }
}

final class ProtectedTitle
{
    public function getTitle(): string { return untrusted(); }
    protected function title(): string { return 'literal'; }
}

final class PrivateTitle
{
    public function getTitle(): string { return untrusted(); }
    private function title(): string { return 'literal'; }
}

echo twig()->render('{{ page.title|raw }}', ['page' => new PublicTitle()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ page.title|raw }}', ['page' => new ProtectedTitle()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ page.title|raw }}', ['page' => new PrivateTitle()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ page.title()|raw }}', ['page' => new PrivateTitle()]);
