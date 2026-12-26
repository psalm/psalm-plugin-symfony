<?php // FormExtension::getExtendedTypes must return iterables of FormTypeInterface

namespace Forms\AbstractTypeExtension\FormExtensionGetExtendedTypesMustReturn;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\FormType;

/**
 * @extends AbstractTypeExtension<string>
 */
final class TestExtension extends AbstractTypeExtension
{
    #[\Override]
    public static function getExtendedTypes(): iterable
    {
        yield FormType::class;
    }
}
