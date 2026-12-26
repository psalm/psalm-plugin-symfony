<?php // Set value keeps object instance if an object is passed

namespace PropertyAccessorInterface\SetValueKeepsObjectInstanceIfObjectPassed;

use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

use function Psalm\Testing\assertType;

/** @var PropertyAccessorInterface $propertyAccessor createPropertyAccessor() returns the PropertyAccessor class before Symfony 7 */
$propertyAccessor = PropertyAccess::createPropertyAccessor();

final class Company
{
    public string $name = 'Acme';
}
$company = new Company();

$propertyAccessor->setValue($company, 'name', 'Acme v2');

assertType('Company', $company);
