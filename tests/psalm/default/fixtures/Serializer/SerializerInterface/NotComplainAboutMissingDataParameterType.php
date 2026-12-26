<?php // Psalm does not complain about the missing $data parameter type in the serializer implementation

namespace Serializer\SerializerInterface\NotComplainAboutMissingDataParameterType;

use Symfony\Component\Serializer\SerializerInterface;

final class Serializer implements SerializerInterface
{
    #[\Override]
    public function serialize(mixed $data, string $format, array $context = []): string
    {
        return '';
    }

    #[\Override]
    public function deserialize(mixed $data, string $type, string $format, array $context = []): mixed
    {
        return [];
    }
}
