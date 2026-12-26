<?php // Circular object graph does not cause infinite recursion

namespace Serializer\DenormalizerInterface\CircularObjectGraphNotCauseInfiniteRecursion;

use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

/** @psalm-suppress PossiblyUnusedProperty */
final class Node {
    public ?Node $parent = null;
    public function __construct(public string $value) {}
}

function test(DenormalizerInterface $denormalizer): void
{
    $denormalizer->denormalize([], Node::class);
}
