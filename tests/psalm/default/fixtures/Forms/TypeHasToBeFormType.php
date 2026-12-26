<?php // Where Symfony expects the class of a form type, another class is reported

namespace Forms\TypeHasToBeFormType;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormFactoryInterface;

function factory(FormFactoryInterface $factory): void
{
    $factory->create(CollectionType::class);
    $factory->createNamed('name', CollectionType::class);
    $factory->createBuilder(CollectionType::class);
    $factory->createNamedBuilder('name', CollectionType::class);

    // error: InvalidArgument "FormFactoryInterface::create expects class-string<Symfony\Component\Form\FormTypeInterface>, but stdClass::class provided"
    $factory->create(\stdClass::class);
    // error: InvalidArgument "FormFactoryInterface::createNamed expects class-string<Symfony\Component\Form\FormTypeInterface>, but stdClass::class provided"
    $factory->createNamed('name', \stdClass::class);
    // error: InvalidArgument "FormFactoryInterface::createBuilder expects class-string<Symfony\Component\Form\FormTypeInterface>, but stdClass::class provided"
    $factory->createBuilder(\stdClass::class);
    // error: InvalidArgument "FormFactoryInterface::createNamedBuilder expects class-string<Symfony\Component\Form\FormTypeInterface>, but stdClass::class provided"
    $factory->createNamedBuilder('name', \stdClass::class);
}

/** @param FormBuilderInterface<mixed> $builder */
function builder(FormBuilderInterface $builder): void
{
    $builder->create('without_type');
    $builder->create('name', CollectionType::class);

    // error: InvalidArgument "FormBuilderInterface::create expects class-string<Symfony\Component\Form\FormTypeInterface>|null, but stdClass::class provided"
    $builder->create('name', \stdClass::class);
}

/** @extends AbstractTypeExtension<mixed> */
final class ExtensionOfFormType extends AbstractTypeExtension
{
    #[\Override]
    public static function getExtendedTypes(): iterable
    {
        yield CollectionType::class;
    }
}

/** @extends AbstractTypeExtension<mixed> */
final class ExtensionOfOtherClass extends AbstractTypeExtension
{
    #[\Override]
    // error: InvalidReturnType "The declared return type 'iterable<mixed, class-string<Symfony\Component\Form\FormTypeInterface>>' for Forms\TypeHasToBeFormType\ExtensionOfOtherClass::getExtendedTypes is incorrect, got 'Generator<int, stdClass::class, mixed, null>'"
    public static function getExtendedTypes(): iterable
    {
        yield \stdClass::class;
    }
}
