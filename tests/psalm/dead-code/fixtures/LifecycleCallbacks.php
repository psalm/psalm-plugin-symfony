<?php // Doctrine calls the methods of an entity that have the attribute of a lifecycle event

namespace LifecycleCallbacks;

use Doctrine\ORM\Mapping as ORM;

final class Order
{
    #[ORM\PrePersist]
    public function onPrePersist(): void {}

    #[ORM\PostPersist]
    public function onPostPersist(): void {}

    #[ORM\PreUpdate]
    public function onPreUpdate(): void {}

    #[ORM\PostUpdate]
    public function onPostUpdate(): void {}

    #[ORM\PreRemove]
    public function onPreRemove(): void {}

    #[ORM\PostRemove]
    public function onPostRemove(): void {}

    #[ORM\PostLoad]
    public function onPostLoad(): void {}

    #[ORM\PreFlush]
    public function onPreFlush(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method LifecycleCallbacks\Order::unused"
    public function unused(): void {}
}
