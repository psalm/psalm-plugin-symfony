<?php // A class can implement SerializerInterface with the types that Symfony declares

namespace Serializer\SerializerCanBeImplemented;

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
