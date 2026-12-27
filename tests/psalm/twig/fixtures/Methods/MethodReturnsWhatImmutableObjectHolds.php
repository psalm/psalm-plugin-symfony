<?php // An immutable object holds its own taints, which a template takes only from the methods that return them

namespace Methods\MethodReturnsWhatImmutableObjectHolds;

/** @psalm-immutable */
final class Box
{
    public function __construct(private string $content)
    {
    }

    public function getBoxContent(): string
    {
        return $this->content;
    }

    public function getBoxLabel(): string
    {
        return $this->content;
    }

    public function getBoxColor(): string
    {
        return 'red';
    }

    public function getBoxState(): string
    {
        return '' === $this->content ? 'empty' : 'full';
    }
}

$box = new Box(untrusted());

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ box.boxContent()|raw }}', ['box' => $box]);
echo twig()->render('{{ box.getBoxColor()|raw }}', ['box' => $box]);
echo twig()->render('{{ box.getBoxState()|raw }}', ['box' => $box]);

// An unrelated class has a method of this name too
/** @psalm-immutable */
final class Crate
{
    public function getBoxLabel(): string
    {
        return 'literal';
    }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ box.getBoxLabel()|raw }}', ['box' => $box]);

// A method of the parent class returns what the object holds, but only because the child class overrides `pick()`
/** @psalm-immutable */
class Parcel
{
    public function __construct(public string $address, protected Box $box)
    {
    }

    public function pickedParcel(): self
    {
        return $this->pick();
    }

    public function pickedBox(): Box
    {
        return $this->pick()->box;
    }

    protected function pick(): self
    {
        return new self('literal', new Box('literal'));
    }
}

/** @psalm-immutable */
final class Gift extends Parcel
{
    protected function pick(): self
    {
        return $this;
    }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ gift.pickedParcel().address|raw }}', ['gift' => new Gift(untrusted(), new Box('literal'))]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ gift.pickedBox().getBoxLabel()|raw }}', ['gift' => new Gift('literal', $box)]);
