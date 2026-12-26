<?php // Constructors of the classes of a deserialized array are not reported as unused

namespace Serializer\DenormalizerInterface\ConstructorsClassesDeserializedArrayNot;

use Symfony\Component\Serializer\SerializerInterface;

/** @psalm-suppress PossiblyUnusedProperty */
final class Item {
    public function __construct(public string $name) {}
}

/** @return list<Item> */
function test(SerializerInterface $serializer, string $json): array
{
    /** @var list<Item> */
    return $serializer->deserialize($json, Item::class.'[]', 'json');
}
