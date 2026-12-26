<?php // A tainted variable changed by a listener of the platform is rendered into a system prompt

namespace AiTemplateTainting\TaintedVariableChangedListenerPlatform;

use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Message\Template;
use Symfony\AI\Platform\PlatformInterface;

/**
 * @psalm-suppress InvalidReturnType
 * @psalm-capabilities read-props
 */
function platform(): PlatformInterface {}

/**
 * @psalm-suppress InvalidReturnType
 * @psalm-capabilities read-props
 */
function agent(): AgentInterface {}

$untrusted = $_GET['untrusted'] ?? '';
if (!is_string($untrusted)) {
    exit;
}

$messages = new MessageBag(Message::forSystem(Template::string('You are helping {name8}.'))); // error: TaintedLlmPrompt
function onInvocation(\Symfony\AI\Platform\Event\InvocationEvent $event, string $name): void
{
    $event->setOptions(['template_vars' => ['name8' => $name]]);
}
onInvocation(new \Symfony\AI\Platform\Event\InvocationEvent(), $untrusted);
