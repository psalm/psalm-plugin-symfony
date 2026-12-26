<?php // PropertyNotSetInConstructor error is raised when the required setter needs the property to be initialized.

namespace RequiredSetter\PropertyNotSetInConstructorErrorRaisedRequired;

use Symfony\Contracts\Service\Attribute\Required;

final class MyService {
    // error: PropertyNotSetInConstructor "Property RequiredSetter\PropertyNotSetInConstructorErrorRaisedRequired\MyService::$appended is not defined in constructor of RequiredSetter\PropertyNotSetInConstructorErrorRaisedRequired\MyService or in any private or final methods called in the constructor"
    private string $appended;
    // error: PropertyNotSetInConstructor "Property RequiredSetter\PropertyNotSetInConstructorErrorRaisedRequired\MyService::$unset is not defined in constructor of RequiredSetter\PropertyNotSetInConstructorErrorRaisedRequired\MyService or in any private or final methods called in the constructor"
    private string $unset;

    public function __construct(){}

    #[Required]
    private function change(string $value): void {
        $this->appended .= $value;
        unset($this->unset);
    }
}
