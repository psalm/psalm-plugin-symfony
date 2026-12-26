<?php // Psalm recognizes deserialization result as an object when a class is passed as a type

namespace Serializer\SerializerInterface\RecognizesDeserializationResultObjectClass;

use Symfony\Component\Serializer\SerializerInterface;

use function Psalm\Testing\assertType;

function test(SerializerInterface $serializer): void
{
    $result = $serializer->deserialize([], \stdClass::class, 'json');
    assertType('\stdClass', $result);
}
