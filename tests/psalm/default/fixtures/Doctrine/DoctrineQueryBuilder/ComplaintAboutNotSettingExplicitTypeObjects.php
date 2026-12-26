<?php // Complaint about not setting explicit type for objects

namespace Doctrine\DoctrineQueryBuilder\ComplaintAboutNotSettingExplicitTypeObjects;

use Doctrine\ORM\QueryBuilder;

/**
 * @psalm-suppress InvalidReturnType
 * @return QueryBuilder
 */
function qb() {}

$qb = qb();

// error: QueryBuilderSetParameter "To improve performance set explicit type for objects"
$qb->setParameter('date', new \DateTimeImmutable());

$date = new \DateTimeImmutable();
// error: QueryBuilderSetParameter "To improve performance set explicit type for objects"
$qb->setParameter('date', $date);

$qb->setParameter('qb', $qb); // error: QueryBuilderSetParameter "To improve performance set explicit type for objects"
