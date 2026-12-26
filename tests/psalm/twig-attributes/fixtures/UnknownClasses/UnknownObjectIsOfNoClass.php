<?php // An object whose class no type tells gives nothing of the classes that have such an attribute

namespace UnknownClasses\UnknownObjectIsOfNoClass;

final class User { public string $name = ''; }

$user = new User();
$user->name = untrusted();

// Each of these gives a user, but has no type that says so
function unknown(): mixed { return new User(); }
function anObject(): object { return new User(); }
function undeclared() { return new User(); }

final class Holder
{
    /** @var mixed */
    public $unknown;
    public ?object $object = null;
    public function getUndeclared() { return new User(); }
}

echo twig()->render('{{ value.name|raw }}', ['value' => unknown()]);
echo twig()->render('{{ value.name|raw }}', ['value' => anObject()]);
echo twig()->render('{{ value.name|raw }}', ['value' => undeclared()]);
echo twig()->render('{{ value.name|raw }}', ['value' => rand(0, 1) === 1 ? unknown() : 'literal']);

// Its attributes, and its items
echo twig()->render('{{ value.anything.name|raw }}', ['value' => unknown()]);
echo twig()->render('{% for item in value %}{{ item.name|raw }}{% endfor %}', ['value' => unknown()]);

// In an object of a known class
echo twig()->render('{{ holder.unknown.name|raw }}', ['holder' => new Holder()]);
echo twig()->render('{{ holder.object.name|raw }}', ['holder' => new Holder()]);
echo twig()->render('{{ holder.undeclared.name|raw }}', ['holder' => new Holder()]);
