<?php // doctrine.orm.entity_listener tag method is marked as used

namespace Doctrine\EntityListener\DoctrineOrmEntityListenerTagMethodMarkedUsed;

final class ProductListener
{
    public function onPrePersist(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method Doctrine\EntityListener\DoctrineOrmEntityListenerTagMethodMarkedUsed\ProductListener::unusedMethod"
    public function unusedMethod(): void {}
}
