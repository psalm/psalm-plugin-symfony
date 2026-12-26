<?php // Psalm does not recognize denormalization result type when a string is passed as a type

namespace Serializer\DenormalizerInterface\NotRecognizeDenormalizationResultTypeString;

use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

use function Psalm\Testing\assertType;

function test(DenormalizerInterface $denormalizer): void
{
    // error: MixedAssignment "Unable to determine the type that $result is being assigned to"
    $result = $denormalizer->denormalize([], 'stdClass[]');
    assertType('mixed', $result);
}
