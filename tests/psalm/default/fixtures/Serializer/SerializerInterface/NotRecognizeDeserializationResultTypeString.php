<?php // Psalm does not recognize deserialization result type when a string is passed as a type

namespace Serializer\SerializerInterface\NotRecognizeDeserializationResultTypeString;

use Symfony\Component\Serializer\SerializerInterface;

use function Psalm\Testing\assertType;

function test(SerializerInterface $serializer): void
{
    // error: MixedAssignment "Unable to determine the type that $result is being assigned to"
    $result = $serializer->deserialize([], 'stdClass[]', 'json');
    assertType('mixed', $result);
}
