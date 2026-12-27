<?php // What an object made from the request sets itself is safe, as the client does not choose it

namespace Taints\ControllerArguments\MappedObjectKeepsItsOwnValues;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Serializer\Attribute\Ignore;

final class PrivateProperty
{
    private string $state = 'new';

    public function __construct(public readonly string $text) {}

    public function getState(): string { return $this->state; }
}

final class IgnoredProperties
{
    #[Ignore]
    public string $state = 'new';

    public function __construct(#[Ignore] public readonly string $ip = '') {}
}

final class EscapingSetter
{
    private string $text = '';

    public function setText(string $text): void { $this->text = htmlspecialchars($text, ENT_QUOTES); }

    public function getText(): string { return $this->text; }
}

// The serializer prefers the setter to the public property
final class EscapingSetterOfPublicProperty
{
    public string $text = '';

    public function setText(string $text): void { $this->text = htmlspecialchars($text, ENT_QUOTES); }
}

// It does not call a method with two required parameters, so it writes to the property
final class NoSetter
{
    public string $text = '';

    public function setText(string $text, string $language): void { $this->text = htmlspecialchars($language.$text, ENT_QUOTES); }
}

final class PostController
{
    public function privateProperty(#[MapRequestPayload] PrivateProperty $object): Response { return new Response($object->getState()); }

    public function ignoredProperties(#[MapRequestPayload] IgnoredProperties $object): Response { return new Response($object->state.$object->ip); }

    public function escapingSetter(#[MapRequestPayload] EscapingSetter $object): Response { return new Response($object->getText()); }

    public function escapingSetterOfPublicProperty(#[MapRequestPayload] EscapingSetterOfPublicProperty $object): Response { return new Response($object->text); }

    // error: TaintedHtml
    public function noSetter(#[MapRequestPayload] NoSetter $object): Response { return new Response($object->text); }
}
