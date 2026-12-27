<?php // A method gives a template the taint of an argument only if it returns the argument

namespace Methods\ReturnedArgumentIsTainted;

// A template does not tell the class of an object, so the plugin looks for the methods of that name in all classes. No
// other fixture of this suite may have a method of the same name.
final class Price
{
    public function inCurrency(string $currency): string
    {
        return '1 '.$currency;
    }

    public function getFormattedPrice(string $currency): string
    {
        return '1 '.$currency;
    }

    public function inCity(string $currency, string $city): string
    {
        return '' === $city ? '1 '.$currency : '1';
    }

    public function withDiscount(string $code): string
    {
        return '' === $code ? '1' : '2';
    }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ price.inCurrency(text)|raw }}', ['price' => new Price(), 'text' => untrusted()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ price.formattedPrice(text)|raw }}', ['price' => new Price(), 'text' => untrusted()]);
echo twig()->render('{{ price.inCity("EUR", text)|raw }}', ['price' => new Price(), 'text' => untrusted()]);

// The method of the class and its overrides are followed
abstract class Ticket
{
    public function seatIn(string $row): string
    {
        return '' === $row ? '1' : '2';
    }

    public function gateIn(string $hall): string
    {
        return '' === $hall ? '1' : '2';
    }
}

final class ConcertTicket extends Ticket
{
    public function seatIn(string $row): string
    {
        return $row.' 1';
    }

    public function gateIn(string $hall): string
    {
        return '' === $hall ? '3' : '4';
    }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ ticket.seatIn(text)|raw }}', ['ticket' => new ConcertTicket(), 'text' => untrusted()]);
echo twig()->render('{{ ticket.gateIn(text)|raw }}', ['ticket' => new ConcertTicket(), 'text' => untrusted()]);

// An unrelated class has a method of this name too. Neither returns the argument, but the plugin does not follow the
// methods of unrelated classes, and expects that they do
final class Voucher
{
    public function withDiscount(string $code): string
    {
        return '' === $code ? '1' : '2';
    }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ price.withDiscount(text)|raw }}', ['price' => new Price(), 'text' => untrusted()]);

// No class has a method of this name, so the plugin follows `__call`, which does not return its arguments
final class PriceProxy
{
    public function __call(string $name, array $arguments): string
    {
        return [] === $arguments ? $name : '1';
    }
}

echo twig()->render('{{ price.methodOfNoClass(text)|raw }}', ['price' => new PriceProxy(), 'text' => untrusted()]);
