<?php // Constructor of denormalized top-level class is not reported as unused

namespace Serializer\DenormalizerInterface\ConstructorDenormalizedTopLevelClassNot;

use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final class Address {
    public function __construct(public string $street) {}
}

function test(DenormalizerInterface $denormalizer): string
{
    $address = $denormalizer->denormalize([], Address::class);
    return $address->street;
}
