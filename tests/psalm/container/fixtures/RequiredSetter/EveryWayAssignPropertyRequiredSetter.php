<?php // Every way to assign a property in a required setter initializes it.

namespace RequiredSetter\EveryWayAssignPropertyRequiredSetter;

use Symfony\Contracts\Service\Attribute\Required;

final class MyService {
    private string $assigned;
    private ?string $coalesced;
    private string $first;
    private string $second;
    /** @var list<string> */
    private array $offset;
    private string $reference;
    /** @var array<string> */
    private array $matches;

    public function __construct(){}

    /** @param array{string, array{string}} $pair */
    #[Required]
    private function setAll(string $value, array $pair): void {
        if ($value !== '') {
            $this->assigned = $value;
        }
        $this->coalesced ??= $value;
        [$this->first, [$this->second]] = $pair;
        $this->offset[] = $value;
        $this->reference = &$value;
        preg_match('/a/', $value, $this->matches);
    }
}
