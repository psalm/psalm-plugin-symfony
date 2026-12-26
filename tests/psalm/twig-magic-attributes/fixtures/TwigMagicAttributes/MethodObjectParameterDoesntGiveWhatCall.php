<?php // A method of an object parameter doesn't give what its __call returns

namespace TwigMagicAttributes\MethodObjectParameterDoesntGiveWhatCall;

/** @psalm-api */
final class Caller
{
    private string $value = '';

    public function set(string $value): void
    {
        $this->value = $value;
    }

    public function getName(): string
    {
        return 'literal';
    }

    public function __call(string $name, array $arguments): string
    {
        return $this->value;
    }
}

$caller = new Caller();
$caller->set(untrusted());
echo twig()->render('TwigMagicAttributes/MethodObjectParameterDoesntGiveWhatCall/index.html.twig', ['caller' => $caller]);
