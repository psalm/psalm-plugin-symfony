@symfony-common
Feature: LDAP tainting

  Background:
    Given I have issue handlers "UnusedVariable" suppressed
    And I have Symfony plugin enabled
    And I have the following code preamble
      """
      <?php

      use Symfony\Component\HttpFoundation\Request;
      use Symfony\Component\Ldap\Ldap;
      use Symfony\Component\Ldap\LdapInterface;
      """

  Scenario: The client chooses a part of the LDAP filter
    Given I have the following code
      """
      final class UserController
      {
        public function __invoke(Request $request, LdapInterface $ldap): void
        {
          $ldap->query('dc=example,dc=org', '(uid='.(string) $request->query->get('name').')');
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message                       |
      | TaintedLdap | Detected tainted LDAP request |
    And I see no other errors

  Scenario: The client chooses a part of the distinguished name
    Given I have the following code
      """
      final class UserController
      {
        public function __invoke(Request $request, LdapInterface $ldap): void
        {
          $ldap->query('ou='.(string) $request->query->get('unit').',dc=example,dc=org', '(uid=admin)');
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message                       |
      | TaintedLdap | Detected tainted LDAP request |
    And I see no other errors

  Scenario: The client chooses a part of the filter given to the Ldap class
    Given I have the following code
      """
      final class UserController
      {
        public function __invoke(Request $request): void
        {
          Ldap::create('ext_ldap')->query('dc=example,dc=org', '(uid='.(string) $request->query->get('name').')');
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type        | Message                       |
      | TaintedLdap | Detected tainted LDAP request |
    And I see no other errors

  Scenario: The client input is escaped before it joins the LDAP filter
    Given I have the following code
      """
      final class UserController
      {
        public function __invoke(Request $request, LdapInterface $ldap): void
        {
          $name = $ldap->escape((string) $request->query->get('name'), '', LdapInterface::ESCAPE_FILTER);
          $ldap->query('dc=example,dc=org', '(uid='.$name.')');
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: The client input is escaped by the Ldap class
    Given I have the following code
      """
      final class UserController
      {
        public function __invoke(Request $request): void
        {
          $ldap = Ldap::create('ext_ldap');
          $name = $ldap->escape((string) $request->query->get('name'), '', LdapInterface::ESCAPE_FILTER);
          $ldap->query('dc=example,dc=org', '(uid='.$name.')');
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see no errors

  Scenario: Escaping for LDAP does not make the client input safe for HTML
    Given I have the following code
      """
      final class UserController
      {
        public function __invoke(Request $request, LdapInterface $ldap): void
        {
          echo $ldap->escape((string) $request->query->get('name'));
        }
      }
      """
    When I run Psalm with taint analysis
    Then I see these errors
      | Type                  | Message                                    |
      | TaintedHtml           | Detected tainted HTML                      |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes |
    And I see no other errors

  Scenario: The methods of LdapInterface keep their types
    Given I have the following code
      """
      function countUsers(LdapInterface $ldap): int
      {
        $ldap->bind('cn=admin', 'password');
        $ldap->getEntryManager();

        return count($ldap->query('dc=example,dc=org', '(uid='.$ldap->escape('admin', '', LdapInterface::ESCAPE_FILTER).')')->execute());
      }

      echo countUsers(Ldap::create('ext_ldap'));
      """
    When I run Psalm
    Then I see no errors
