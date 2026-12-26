<?php // Constructor of list sub-object is not reported as unused

namespace Serializer\DenormalizerInterface\ConstructorListSubObjectNotReportedUnused;

use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

/** @psalm-suppress PossiblyUnusedProperty */
final class Tag {
    public function __construct(public string $name) {}
}
/** @psalm-suppress PossiblyUnusedProperty */
final class Post {
    /** @var list<Tag> */
    public array $tags = [];
    public function __construct(public string $title) {}
}

function test(DenormalizerInterface $denormalizer): void
{
    $denormalizer->denormalize([], Post::class);
}
