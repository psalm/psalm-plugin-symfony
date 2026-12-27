<?php // The object that a filter or a function gives is of the class that its PHP callable returns

namespace Callables\ResultIsObjectOfReturnType;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class User
{
    public string $name = '';
    public string $id = '';
}

final class Title
{
    public string $name = '';
}

final class TwigExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('user', [self::class, 'getUser']),
            new TwigFilter('title_object', [self::class, 'getTitle']),
            new TwigFilter('user_and_title', [self::class, 'getUserAndTitle']),
            new TwigFilter('user_without_type', [self::class, 'getUserWithoutType']),
            new TwigFilter('text', [self::class, 'getText']),
            new TwigFilter('checksum', 'crc32'),
        ];
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('user', [self::class, 'getUser'])];
    }

    public static function getUser(): User
    {
        return new User();
    }

    public static function getTitle(): Title
    {
        return new Title();
    }

    /** @return array{user: User, title: Title} */
    public static function getUserAndTitle(): array
    {
        return ['user' => new User(), 'title' => new Title()];
    }

    /** @psalm-suppress MissingReturnType */
    public static function getUserWithoutType()
    {
        return new User();
    }

    public static function getText(): string
    {
        return '';
    }
}

// Psalm keeps the taints of a property for its class, so each User has this name
$user = new User();
$user->name = untrusted();

$value = ['value' => 1];

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ (value|user).name|raw }}', $value);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ user().name|raw }}', $value);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ (value|user_and_title).user.name|raw }}', $value);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% macro show(given) %}{{ given.name|raw }}{% endmacro %}{{ _self.show(user()) }}', $value);

// Another property, or an object of another class
echo twig()->render('{{ (value|user).id|raw }}', $value);
echo twig()->render('{{ (value|title_object).name|raw }}', $value);
echo twig()->render('{{ (value|user_and_title).title.name|raw }}', $value);

// No object, also from a builtin of PHP, or a class that the plugin cannot tell
echo twig()->render('{{ (value|text).name|raw }}', $value);
echo twig()->render('{{ (value|checksum).name|raw }}', $value);
echo twig()->render('{{ (value|user_without_type).name|raw }}', $value);
