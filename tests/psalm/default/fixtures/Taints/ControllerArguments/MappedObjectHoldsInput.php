<?php // An object that Symfony makes from the request holds input wherever the serializer writes to it

namespace Taints\ControllerArguments\MappedObjectHoldsInput;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

final class Filter
{
    public function __construct(public readonly string $author) {}
}

final class Comment
{
    public function __construct(public readonly string $text) {}
}

abstract class Message
{
    public string $text = '';
}

final class Email extends Message {}

final class Title
{
    private string $text = '';

    public function setText(string $text): void { $this->text = $text; }

    public function getText(): string { return $this->text; }
}

final class Tags
{
    /** @var list<string> */
    private array $tags = [];

    public function addTag(string $tag): void { $this->tags[] = $tag; }

    // The serializer calls an adder only if there is a remover
    public function removeTag(string $tag): void { $this->tags = array_values(array_diff($this->tags, [$tag])); }

    /** @return list<string> */
    public function getTags(): array { return $this->tags; }
}

final class Book
{
    /** @param list<Author> $authors */
    public function __construct(public readonly array $authors) {}
}

final class Author
{
    // An object may hold others of its class
    public function __construct(public readonly string $name, public readonly ?Author $parent = null) {}
}

/** @psalm-immutable */
final class Money
{
    public function __construct(public readonly string $currency) {}
}

final class Customer
{
    public function __construct(public readonly Address $address) {}
}

/** @psalm-immutable */
final class Address
{
    public function __construct(public readonly string $city) {}
}

/** @psalm-suppress PropertyNotSetInConstructor Symfony sets $metadata */
#[\Attribute(\Attribute::TARGET_PARAMETER)]
final class Payload extends MapRequestPayload {}

final class Note
{
    public string $text = '';
}

final class PostController
{
    // error: TaintedHtml
    public function constructorFromQuery(#[MapQueryString] Filter $filter): Response { return new Response($filter->author); }

    // error: TaintedHtml
    public function constructorFromBody(#[MapRequestPayload] Comment $comment): Response { return new Response($comment->text); }

    // error: TaintedHtml
    public function publicPropertyOfParent(#[MapRequestPayload] Email $email): Response { return new Response($email->text); }

    // error: TaintedHtml
    public function setter(#[MapRequestPayload] Title $title): Response { return new Response($title->getText()); }

    // error: TaintedHtml
    public function adder(#[MapRequestPayload] Tags $tags): Response { return new Response($tags->getTags()[0] ?? ''); }

    // error: TaintedHtml
    public function nestedObject(#[MapRequestPayload] Book $book): Response { return new Response($book->authors[0]->name ?? ''); }

    // Psalm tracks the taints of each immutable object, not those of its class
    // error: TaintedHtml
    public function immutable(#[MapRequestPayload] Money $money): Response { return new Response($money->currency); }

    // error: TaintedHtml
    public function nestedImmutable(#[MapRequestPayload] Customer $customer): Response { return new Response($customer->address->city); }

    // error: TaintedHtml
    public function extendedAttribute(#[Payload] Note $note): Response { return new Response($note->text); }
}
