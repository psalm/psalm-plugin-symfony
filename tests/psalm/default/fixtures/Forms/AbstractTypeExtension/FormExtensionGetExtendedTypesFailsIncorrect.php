<?php // FormExtension::getExtendedTypes fails with incorrect types

namespace Forms\AbstractTypeExtension\FormExtensionGetExtendedTypesFailsIncorrect;

use Symfony\Component\Form\AbstractTypeExtension;

/**
 * @extends AbstractTypeExtension<string>
 */
final class TestExtension extends AbstractTypeExtension
{
    #[\Override]
    // error: InvalidReturnType "The declared return type 'iterable<mixed, class-string<Symfony\Component\Form\FormTypeInterface>>' for Forms\AbstractTypeExtension\FormExtensionGetExtendedTypesFailsIncorrect\TestExtension::getExtendedTypes is incorrect, got 'Generator<int, stdClass::class, mixed, null>'"
    public static function getExtendedTypes(): iterable
    {
        yield \stdClass::class;
    }
}
