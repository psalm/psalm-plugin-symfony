<?php // The class name given as type is the type of the result

namespace Serializer\ResultHasGivenType;

use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\SerializerInterface;

use function Psalm\Testing\assertType;

function test(DenormalizerInterface $denormalizer, SerializerInterface $serializer): void
{
    assertType('\stdClass', $denormalizer->denormalize([], \stdClass::class));
    assertType('\stdClass', $serializer->deserialize('{}', \stdClass::class, 'json'));

    // Any other string can be a type that only a normalizer of the project knows
    assertType('mixed', $denormalizer->denormalize([], 'stdClass[]'));
    assertType('mixed', $serializer->deserialize('[]', 'stdClass[]', 'json'));
}
