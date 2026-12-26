<?php // A method that the twigRenderMethod option names renders a template, as do those that override or implement it

namespace ConfiguredMethodRendersTemplate;

class Renderer
{
    public function render(string $template, array $variables): string
    {
        return '';
    }
}

final class OverridingRenderer extends Renderer
{
    public function render(string $template, array $variables): string
    {
        return '';
    }
}

interface RendererInterface
{
    public function render(string $template, array $variables): string;
}

final class ImplementingRenderer implements RendererInterface
{
    public function render(string $template, array $variables): string
    {
        return '';
    }
}

/** @psalm-mutable */
final class StaticRenderer
{
    /** @psalm-impure */
    public static function render(string $template, array $variables): string
    {
        return '';
    }
}

/** Its option also names the positions of the arguments */
final class LaterArgumentsRenderer
{
    public static function fetch(string $title, string $template, array $variables): string
    {
        return '';
    }
}

/** No option names it */
final class OtherRenderer
{
    public function render(string $template, array $variables): string
    {
        return '';
    }
}

$untrusted = ['untrusted' => untrusted()];

// error: TaintedHtml, TaintedTextWithQuotes
echo (new Renderer())->render('{{ untrusted|raw }}', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo (new OverridingRenderer())->render('{{ untrusted|raw }}', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo (new ImplementingRenderer())->render('{{ untrusted|raw }}', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo StaticRenderer::render('{{ untrusted|raw }}', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo LaterArgumentsRenderer::fetch('Title', 'later_arguments.html.twig', $untrusted);
echo (new OtherRenderer())->render('{{ untrusted|raw }}', $untrusted);

// A call gives the output of its own template, not that of the other calls of the method
(new Renderer())->render('{{ untrusted|raw }}', $untrusted);
echo (new Renderer())->render('{{ untrusted }}', $untrusted);
StaticRenderer::render('{{ untrusted|raw }}', $untrusted);
echo StaticRenderer::render('{{ untrusted }}', $untrusted);
