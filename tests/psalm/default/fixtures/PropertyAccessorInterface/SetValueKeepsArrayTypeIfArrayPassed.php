<?php // Set value keeps array type if array is passed

namespace PropertyAccessorInterface\SetValueKeepsArrayTypeIfArrayPassed;

use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

use function Psalm\Testing\assertType;

/** @var PropertyAccessorInterface $propertyAccessor createPropertyAccessor() returns the PropertyAccessor class before Symfony 7 */
$propertyAccessor = PropertyAccess::createPropertyAccessor();

$company = ['name' => 'Acme'];

$propertyAccessor->setValue($company, 'name', 'Acme v2');

assertType('array{name: \'Acme\'}', $company);
