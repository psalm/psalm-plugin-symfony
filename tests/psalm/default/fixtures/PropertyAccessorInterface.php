<?php // setValue() keeps the types of its first argument and of the accessor

namespace PropertyAccessorInterface;

use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

use function Psalm\Testing\assertType;

final class Company
{
    public string $name = 'Acme';

    public function __construct(
        private PropertyAccessorInterface $propertyAccessor,
    ) {
    }

    public function rename(Company $company): void
    {
        $this->propertyAccessor->setValue($company, 'name', 'Acme v2');
        $this->propertyAccessor->setValue($company, 'name', 'Acme v3');
    }
}

/** @var PropertyAccessorInterface $propertyAccessor createPropertyAccessor() returns the PropertyAccessor class before Symfony 7 */
$propertyAccessor = PropertyAccess::createPropertyAccessor();

$array = ['name' => 'Acme'];
$propertyAccessor->setValue($array, 'name', 'Acme v2');
assertType('array{name: \'Acme\'}', $array);

$company = new Company($propertyAccessor);
$propertyAccessor->setValue($company, 'name', 'Acme v2');
assertType('Company', $company);
$company->rename($company);
