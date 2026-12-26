<?php // NonInvariantDocblockPropertyType error about $errorNames is not raised

// psalm-tester: requires symfony/validator <7

namespace Validator\Constraint\NonInvariantDocblockPropertyTypeErrorAbout;

use Symfony\Component\Validator\Constraint;

final class CustomConstraint extends Constraint
{
    /**
     * @var array<string, string>
     */
    protected static $errorNames = [
        'test' => 'test',
    ];
}
