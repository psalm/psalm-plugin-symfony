<?php // The properties that a required setter assigns need no initialization in the constructor

namespace RequiredSetter;

use Symfony\Contracts\Service\Attribute\Required;

final class Service {}

final class Consumer
{
    private Service $byAttribute;
    private Service $byQualifiedAttribute;
    private Service $byAnnotation;
    private Service $withoutAttribute; // error: PropertyNotSetInConstructor "Consumer::$withoutAttribute is not defined"

    public function __construct() {}

    #[Required]
    private function setByAttribute(Service $service): void
    {
        $this->byAttribute = $service;
    }

    #[\Symfony\Contracts\Service\Attribute\Required]
    private function setByQualifiedAttribute(Service $service): void
    {
        $this->byQualifiedAttribute = $service;
    }

    /** @required */
    private function setByAnnotation(Service $service): void
    {
        $this->byAnnotation = $service;
    }

    private function setWithoutAttribute(Service $service): void
    {
        $this->withoutAttribute = $service;
    }
}

final class EveryWayToAssign
{
    private string $assigned;
    private ?string $coalesced;
    private string $first;
    private string $second;
    /** @var list<string> */
    private array $offset;
    private string $reference;
    /** @var array<string> */
    private array $matches;

    // These change a property and do not initialize it
    private string $appended; // error: PropertyNotSetInConstructor "EveryWayToAssign::$appended is not defined"
    private string $unset; // error: PropertyNotSetInConstructor "EveryWayToAssign::$unset is not defined"

    public function __construct() {}

    /** @param array{string, array{string}} $pair */
    #[Required]
    private function set(string $value, array $pair): void
    {
        if ($value !== '') {
            $this->assigned = $value;
        }
        $this->coalesced ??= $value;
        [$this->first, [$this->second]] = $pair;
        $this->offset[] = $value;
        $this->reference = &$value;
        preg_match('/a/', $value, $this->matches);

        $this->appended .= $value;
        unset($this->unset);
    }
}
