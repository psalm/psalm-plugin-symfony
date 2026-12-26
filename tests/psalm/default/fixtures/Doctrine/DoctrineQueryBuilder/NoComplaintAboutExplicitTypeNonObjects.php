<?php // No complaint about explicit type for non-objects

namespace Doctrine\DoctrineQueryBuilder\NoComplaintAboutExplicitTypeNonObjects;

use Doctrine\ORM\QueryBuilder;

/**
 * @psalm-suppress InvalidReturnType
 * @return QueryBuilder
 */
function qb() {}

$qb = qb();
$qb->setParameter('string', 'string');
$qb->setParameter('integer', 1);
$qb->setParameter('bool', true);

$string = 'string';
$int = 1;
$bool = false;
$qb->setParameter('string', $string);
$qb->setParameter('integer', $int);
$qb->setParameter('bool', $bool);
