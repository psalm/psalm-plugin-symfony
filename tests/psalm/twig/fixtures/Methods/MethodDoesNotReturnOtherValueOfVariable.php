<?php // If a variable holds a tainted string or an object, a method of the object does not return the string

namespace Methods\MethodDoesNotReturnOtherValueOfVariable;

final class Comment
{
    public function getCommentTitle(): string
    {
        return 'literal';
    }

    public function getCaption(): string
    {
        return 'literal';
    }

    public function getAltText(): string
    {
        return 'literal';
    }

    public function getMessage(): string
    {
        return 'literal';
    }

    public function getContent(): string
    {
        return 'literal';
    }
}

$item = isset($_GET['comment']) ? new Comment() : untrusted();

// The string itself is tainted
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ item|raw }}', ['item' => $item]);

// No other class has a method of this name
echo twig()->render('{{ item.getCommentTitle()|raw }}', ['item' => $item]);

// An unrelated class, mutable or immutable, has one too
final class Photo
{
    public function getCaption(): string
    {
        return 'literal';
    }
}

/** @psalm-immutable */
final class ImmutablePhoto
{
    public function getAltText(): string
    {
        return 'literal';
    }
}

echo twig()->render('{{ item.getCaption()|raw }}', ['item' => $item]);
echo twig()->render('{{ item.getAltText()|raw }}', ['item' => $item]);

// A builtin class (Exception) or one with a stub (Request) has one too
echo twig()->render('{{ item.getMessage()|raw }}', ['item' => $item]);
echo twig()->render('{{ item.getContent()|raw }}', ['item' => $item]);
