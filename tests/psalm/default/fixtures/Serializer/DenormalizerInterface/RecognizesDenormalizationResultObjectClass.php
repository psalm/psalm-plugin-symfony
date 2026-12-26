<?php // Psalm recognizes denormalization result as an object when a class is passed as a type

namespace Serializer\DenormalizerInterface\RecognizesDenormalizationResultObjectClass;

use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

use function Psalm\Testing\assertType;

function test(DenormalizerInterface $denormalizer): void
{
    $result = $denormalizer->denormalize([], \stdClass::class);
    assertType('\stdClass', $result);
}
