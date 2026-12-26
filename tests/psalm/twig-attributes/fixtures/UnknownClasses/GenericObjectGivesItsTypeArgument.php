<?php // What a generic object gives is of the class of its type argument

namespace UnknownClasses\GenericObjectGivesItsTypeArgument;

final class User { public string $name = ''; }
final class Page { public string $name = ''; }

$user = new User();
$user->name = untrusted();

/** @template T of object */
class Repository
{
    /** @param T $first */
    public function __construct(public object $first) {}
    /** @return T */
    public function one(): object { return $this->first; }
    /** @return Repository<T> */
    public function again(): self { return $this; }
    /** @return list<T> */
    public function all(): array { return [$this->first]; }
    /** @return array{item: T} */
    public function shape(): array { return ['item' => $this->first]; }
    /** @return ($name is null ? Page : T) */
    public function find(?string $name = null): object { return null === $name ? new Page() : $this->first; }
    /** @return ($isA is true ? array{a: T} : array{b: T}) */
    public function either(bool $isA): array { return $isA ? ['a' => $this->first] : ['b' => $this->first]; }
    /** @return iterable<string> */
    public function names(): iterable { return ['literal']; }
}

// A property and the methods
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ repository.first.name|raw }}', ['repository' => new Repository(new User())]);
echo twig()->render('{{ repository.first.name|raw }}', ['repository' => new Repository(new Page())]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ repository.one.name|raw }}', ['repository' => new Repository(new User())]);
echo twig()->render('{{ repository.one.name|raw }}', ['repository' => new Repository(new Page())]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ repository.again.one.name|raw }}', ['repository' => new Repository(new User())]);
echo twig()->render('{{ repository.again.one.name|raw }}', ['repository' => new Repository(new Page())]);

// The arrays that hold it
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% for item in repository.all %}{{ item.name|raw }}{% endfor %}', ['repository' => new Repository(new User())]);
echo twig()->render('{% for item in repository.all %}{{ item.name|raw }}{% endfor %}', ['repository' => new Repository(new Page())]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ repository.shape.item.name|raw }}', ['repository' => new Repository(new User())]);
echo twig()->render('{{ repository.shape.item.name|raw }}', ['repository' => new Repository(new Page())]);

// A conditional type gives those of both branches
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ repository.find.name|raw }}', ['repository' => new Repository(new User())]);
echo twig()->render('{{ repository.find.name|raw }}', ['repository' => new Repository(new Page())]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ repository.either.a.name|raw }}', ['repository' => new Repository(new User())]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ repository.either.b.name|raw }}', ['repository' => new Repository(new User())]);
echo twig()->render('{{ repository.either.a.name|raw }}', ['repository' => new Repository(new Page())]);

// A type without the type parameter has nothing of it
echo twig()->render('{{ repository.names.name|raw }}', ['repository' => new Repository(new User())]);
echo twig()->render('{% for item in repository.names %}{{ item.name|raw }}{% endfor %}', ['repository' => new Repository(new User())]);

// The type argument is that of a class extending the generic one, or in the type of a property
/** @extends Repository<User> */
final class UserRepository extends Repository {}
/** @extends Repository<Page> */
final class PageRepository extends Repository {}

final class Site
{
    /** @var Repository<User> */
    public Repository $users;
    /** @var Repository<Page> */
    public Repository $pages;
    public UserRepository $userRepository;
    public PageRepository $pageRepository;
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ repository.one.name|raw }}', ['repository' => new UserRepository(new User())]);
echo twig()->render('{{ repository.one.name|raw }}', ['repository' => new PageRepository(new Page())]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ site.users.one.name|raw }}', ['site' => new Site()]);
echo twig()->render('{{ site.pages.one.name|raw }}', ['site' => new Site()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ site.userRepository.one.name|raw }}', ['site' => new Site()]);
echo twig()->render('{{ site.pageRepository.one.name|raw }}', ['site' => new Site()]);
