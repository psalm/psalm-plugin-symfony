<?php // Set value does not modify the propertyAccessor variable

namespace PropertyAccessorInterface\SetValueNotModifyPropertyAccessorVariable;

use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/** @var PropertyAccessorInterface $propertyAccessor createPropertyAccessor() returns the PropertyAccessor class before Symfony 7 */
$propertyAccessor = PropertyAccess::createPropertyAccessor();

final class Company
{
    public function __construct(
        private PropertyAccessorInterface $propertyAccessor,
    ) {
    }

    public function doThings(Company $thing): void
    {
        $this->propertyAccessor->setValue($thing, 'foo', 'bar');
        $this->propertyAccessor->setValue($thing, 'foo', 'bar');
    }
}
