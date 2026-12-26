<?php // A tainted property of the objects of a typed list a getter of an object parameter returns is displayed with only the raw filter by an included template looping over them, set to a variable

namespace TwigTaintingWithAnalyzer\TaintedPropertyObjectsTypedListGetterObjectParameterReturnsDisplayedRawFilterIncluded;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

/**
 * @psalm-api
 * @psalm-capabilities read-props|write-this-props|write-refs
 */
final class Organization
{
    /** @var list<User> */
    private array $users = [];

    /** @psalm-capabilities read-props|write-this-props|write-refs */
    public function addUser(User $user): void
    {
        $this->users[] = $user;
    }

    /** @return list<User> */
    public function getUsers(): array
    {
        return $this->users;
    }
}

$user = new User();
$user->name = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';
$organization = new Organization();
$organization->addUser($user);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedPropertyObjectsTypedListGetterObjectParameterReturnsDisplayedRawFilterIncluded/index.html.twig', ['organization' => $organization]);
