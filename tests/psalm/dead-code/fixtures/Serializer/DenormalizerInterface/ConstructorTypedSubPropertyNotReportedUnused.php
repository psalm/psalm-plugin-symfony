<?php // Constructor of typed sub-property is not reported as unused

namespace Serializer\DenormalizerInterface\ConstructorTypedSubPropertyNotReportedUnused;

use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

/** @psalm-suppress PossiblyUnusedProperty */
final class Street {
    public function __construct(public string $name) {}
}
/** @psalm-suppress PossiblyUnusedProperty */
final class Address {
    public function __construct(public Street $street) {}
}

function test(DenormalizerInterface $denormalizer): void
{
    $denormalizer->denormalize([], Address::class);
}
