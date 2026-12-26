<?php // All lifecycle callback attributes are recognized and flagged methods are still reported

namespace Doctrine\LifecycleCallbacks\AllLifecycleCallbackAttributesRecognized;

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

    // error: PossiblyUnusedMethod "Cannot find any calls to method Doctrine\LifecycleCallbacks\AllLifecycleCallbackAttributesRecognized\Order::unusedMethod"
    public function unusedMethod(): void {}
}
