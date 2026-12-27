<?php // A method that returns static gives an object of the class it is called on, not of the class that declares it

namespace UnknownClasses\StaticIsTheClassOfTheObject;

class Node
{
    public string $name = '';
    public function selfNode(): static { return $this; }
    /** @return array{self: static} */
    public function shape(): array { return ['self' => $this]; }
}

final class Leaf extends Node { public string $title = ''; }

$leaf = new Leaf();
$leaf->title = untrusted();

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ node.selfNode.title|raw }}', ['node' => new Leaf()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ node.shape.self.title|raw }}', ['node' => new Leaf()]);

// Only a leaf has the title, and nothing taints the name
echo twig()->render('{{ node.selfNode.title|raw }}', ['node' => new Node()]);
echo twig()->render('{{ node.shape.self.title|raw }}', ['node' => new Node()]);
echo twig()->render('{{ node.shape.self.name|raw }}', ['node' => new Node()]);
