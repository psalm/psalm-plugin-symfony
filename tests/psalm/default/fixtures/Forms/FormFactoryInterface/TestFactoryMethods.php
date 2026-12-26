<?php // Test factory methods

namespace Forms\FormFactoryInterface\TestFactoryMethods;

final class User {}

use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;

/** @var FormFactoryInterface $factory */

$factory->create(CollectionType::class);
$factory->createNamed('random', CollectionType::class);
$factory->createBuilder(CollectionType::class);
$factory->createNamedBuilder('random', CollectionType::class);

// fail if incorrect class-string is used
// error: InvalidArgument "Argument 1 of Symfony\Component\Form\FormFactoryInterface::create expects class-string<Symfony\Component\Form\FormTypeInterface>, but stdClass::class provided"
$factory->create(\stdClass::class);
