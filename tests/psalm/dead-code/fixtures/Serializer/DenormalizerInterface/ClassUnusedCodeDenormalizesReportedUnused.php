<?php // Class that only unused code denormalizes is reported as unused

namespace Serializer\DenormalizerInterface\ClassUnusedCodeDenormalizesReportedUnused;

use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

// error: UnusedClass "Class Serializer\DenormalizerInterface\ClassUnusedCodeDenormalizesReportedUnused\Address is never used"
final class Address {
    public function __construct(public string $street) {}
}

final class Importer {
    // error: UnusedProperty "Cannot find any references to private property Serializer\DenormalizerInterface\ClassUnusedCodeDenormalizesReportedUnused\Importer::$denormalizer"
    public function __construct(private DenormalizerInterface $denormalizer) {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method Serializer\DenormalizerInterface\ClassUnusedCodeDenormalizesReportedUnused\Importer::import"
    public function import(): Address {
        return $this->denormalizer->denormalize([], Address::class);
    }
}

function test(DenormalizerInterface $denormalizer): Importer
{
    return new Importer($denormalizer);
}
