<?php // A key of an array gives the object that the type of the array has under it

namespace ArrayKeys\KeyGivesItsObject;

final class User { public string $name = ''; public string $id = ''; }
final class Title { public string $name = ''; }

final class Group
{
    /** @var array{admin: User, title: string} */
    public array $shape;
    /** @var array<string, User> */
    public array $users = [];
}

/** @return array<string, User> */
function users(): array { return ['admin' => new User()]; }

$user = new User();
$user->name = untrusted();
$data = ['admin' => $user, 'title' => new Title()];

// The ways to write a key
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ data.admin.name|raw }}', ['data' => $data]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ data["admin"].name|raw }}', ['data' => $data]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ attribute(data, "admin").name|raw }}', ['data' => $data]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ data["ad" ~ "min"].name|raw }}', ['data' => $data]); // may be any key
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ data.0.name|raw }}', ['data' => [$user]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ data[0].name|raw }}', ['data' => [$user]]);

// Another key, another property, or the same one escaped
echo twig()->render('{{ data.title.name|raw }} {{ data.missing.name|raw }}', ['data' => $data]);
echo twig()->render('{{ data.admin.id|raw }}', ['data' => $data]);
echo twig()->render('{{ data.admin.name }}', ['data' => $data]);

// An array whose keys the type does not name, an array in an array, and arrays in an object
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ data.admin.name|raw }}', ['data' => users()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ data.a.b.name|raw }}', ['data' => ['a' => ['b' => $user]]]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ group.shape.admin.name|raw }}', ['group' => new Group()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ group.shape["admin"].name|raw }}', ['group' => new Group()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ group.users.admin.name|raw }}', ['group' => new Group()]);

// The object in a variable of the template, or given to an included one
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% set given = data.admin %}{{ given.name|raw }}', ['data' => $data]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% set given = data["admin"] %}{{ given.name|raw }}', ['data' => $data]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "part" with {given: data.admin} only %}', ['data' => $data], ['part' => '{{ given.name|raw }}']);
