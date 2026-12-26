<?php // A loop variable over the objects of a typed list a getter of an object parameter returns is not given to a template included with `only`

namespace TwigTaintingWithAnalyzer\LoopVariableOverObjectsTypedListGetterObject;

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
echo twig()->render('TwigTaintingWithAnalyzer/LoopVariableOverObjectsTypedListGetterObject/index.html.twig', ['organization' => $organization]);
