<?php // PrePersist method is not reported as unused

namespace Doctrine\LifecycleCallbacks\PrePersistMethodNotReportedUnused;

use Doctrine\ORM\Mapping as ORM;

final class Product
{
    #[ORM\PrePersist]
    public function onPrePersist(): void {}
}
