<?php // The serializer constructs the objects of the class it is given, and those that their properties hold

namespace Serializer;

use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\SerializerInterface;

/** @psalm-suppress PossiblyUnusedProperty */
final class Post
{
    /** @var Tag[] */
    public array $tags = [];
    /** @var list<Comment> */
    public array $comments = [];
    // The same class again must not make an endless loop
    public ?Post $previous = null;

    public function __construct(public Author $author) {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method Serializer\Post::unused"
    public function unused(): void {}
}

/** @psalm-suppress PossiblyUnusedProperty */
final class Tag
{
    public function __construct(public string $name) {}
}

/** @psalm-suppress PossiblyUnusedProperty */
final class Comment
{
    public function __construct(public string $text) {}
}

/** @psalm-suppress PossiblyUnusedProperty */
final class Author
{
    public function __construct(public string $name) {}
}

/** @psalm-suppress PossiblyUnusedProperty */
final class ItemOfDeserializedArray
{
    public function __construct(public string $name) {}
}

function test(DenormalizerInterface $denormalizer, SerializerInterface $serializer): void
{
    $denormalizer->denormalize([], Post::class);
    $serializer->deserialize('[]', ItemOfDeserializedArray::class.'[]', 'json');
}

// Nothing calls import(), so what it denormalizes is unused too

// error: UnusedClass "Class Serializer\OnlyInUnusedMethod is never used"
final class OnlyInUnusedMethod
{
    public function __construct(public string $name) {}
}

final class Importer
{
    // error: PossiblyUnusedMethod "Cannot find any calls to method Serializer\Importer::import"
    public static function import(DenormalizerInterface $denormalizer): OnlyInUnusedMethod
    {
        return $denormalizer->denormalize([], OnlyInUnusedMethod::class);
    }
}

new Importer();
