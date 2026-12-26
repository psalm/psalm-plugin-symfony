<?php // An object given to QueryBuilder::setParameter() needs a type, as Doctrine has to look for it otherwise

namespace Doctrine\QueryObjectWithoutTypeIsReported;

use Doctrine\ORM\QueryBuilder;

function test(QueryBuilder $qb, \DateTimeImmutable $date): void
{
    // error: QueryBuilderSetParameter "To improve performance set explicit type for objects"
    $qb->setParameter('new', new \DateTimeImmutable());
    // error: QueryBuilderSetParameter "To improve performance set explicit type for objects"
    $qb->setParameter('variable', $date);
    $qb->setParameter('typed', $date, 'datetime_immutable');

    $qb->setParameter('string', 'string');
    $qb->setParameter('integer', 1);
    $qb->setParameter('boolean', true);

    $string = 'string';
    $qb->setParameter('string_variable', $string);
    $integer = 1;
    $qb->setParameter('integer_variable', $integer);
    $boolean = false;
    $qb->setParameter('boolean_variable', $boolean);
}
