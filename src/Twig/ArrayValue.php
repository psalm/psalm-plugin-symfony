<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Twig;

use Psalm\Type\Atomic;
use Psalm\Type\Atomic\TNamedObject;

/**
 * An array a template reads (see TemplateEvaluator): one of a PHP type, $type, declared by the class of $receiver if it
 * is given, or one the template itself makes, of the values $values by key and of the values $others of the keys the
 * analysis can't tell.
 *
 * @psalm-import-type Values from TemplateEvaluator
 *
 * @psalm-immutable
 */
final class ArrayValue
{
    /** what tells the array from the others */
    public readonly string $id;

    /**
     * @param array<array-key, Values> $values
     * @param Values                   $others
     */
    public function __construct(
        public readonly ?Atomic $type,
        public readonly ?TNamedObject $receiver = null,
        public readonly array $values = [],
        public readonly array $others = [],
    ) {
        if (null !== $type) {
            $this->id = $type->getId().(null === $receiver ? '' : ' of '.$receiver->getId());

            return;
        }

        $keys = array_keys($values);
        sort($keys, \SORT_STRING);
        $id = '';
        foreach ($keys as $key) {
            $id .= addcslashes((string) $key, '\\:,[]').':'.implode('|', array_keys($values[$key])).',';
        }
        $this->id = '['.$id.implode('|', array_keys($others)).']';
    }
}
