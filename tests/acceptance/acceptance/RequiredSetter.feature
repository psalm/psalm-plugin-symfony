@symfony-common
Feature: Annotation class

  Background:
    Given I have Symfony plugin enabled with the following config
      """
      <containerXml>../../tests/acceptance/container.xml</containerXml>
      """

  Scenario: PropertyNotSetInConstructor error is not raised when the @required annotation is present.
    Given I have the following code
      """
      <?php
      final class MyServiceA {
      }

      final class MyServiceB {
          private MyServiceA $a;
          public function __construct(){}

          /** @required */
          private function setMyServiceA(MyServiceA $a): void { $this->a = $a; }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: PropertyNotSetInConstructor error is raised when the @required annotation is not present.
    Given I have the following code
      """
      <?php
      final class MyServiceA {
      }

      final class MyServiceB {
          private MyServiceA $a;
          public function __construct(){}

          private function setMyServiceA(MyServiceA $a): void { $this->a = $a; }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                        | Message                                                                                                                           |
      | PropertyNotSetInConstructor | Property MyServiceB::$a is not defined in constructor of MyServiceB or in any private or final methods called in the constructor |
    And I see no other errors

  Scenario: PropertyNotSetInConstructor error is not raised when the required attribute is present (with use).
    Given I have the following code
      """
      <?php

      use \Symfony\Contracts\Service\Attribute\Required;

      final class MyServiceA {
      }

      final class MyServiceB {
          private MyServiceA $a;
          public function __construct(){}

          #[Required]
          private function setMyServiceA(MyServiceA $a): void { $this->a = $a; }
      }
      """
    When I run Psalm
    Then I see no errors


  Scenario: PropertyNotSetInConstructor error is not raised when the required attribute is present (without use).
    Given I have the following code
      """
      <?php

      final class MyServiceA {
      }

      final class MyServiceB {
          private MyServiceA $a;
          public function __construct(){}

          #[\Symfony\Contracts\Service\Attribute\Required]
          private function setMyServiceA(MyServiceA $a): void { $this->a = $a; }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Every way to assign a property in a required setter initializes it.
    Given I have the following code
      """
      <?php

      use \Symfony\Contracts\Service\Attribute\Required;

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
      """
    When I run Psalm
    Then I see no errors

  Scenario: PropertyNotSetInConstructor error is raised when the required setter needs the property to be initialized.
    Given I have the following code
      """
      <?php

      use \Symfony\Contracts\Service\Attribute\Required;

      final class MyService {
          private string $appended;
          private string $unset;

          public function __construct(){}

          #[Required]
          private function change(string $value): void {
              $this->appended .= $value;
              unset($this->unset);
          }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                        | Message                                                                                                                               |
      | PropertyNotSetInConstructor | Property MyService::$appended is not defined in constructor of MyService or in any private or final methods called in the constructor |
      | PropertyNotSetInConstructor | Property MyService::$unset is not defined in constructor of MyService or in any private or final methods called in the constructor    |
    And I see no other errors
