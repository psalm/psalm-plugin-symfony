<?php // Variables whose names are not known reach every system prompt with placeholders

namespace AiTemplateTainting\VariablesNamesNotKnownReachEverySystemPrompt;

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

/** @param array<string, string> $variables */
function ask(array $variables): void
{
    // error: TaintedLlmPrompt
    $messages = new MessageBag(Message::forSystem(Template::string('You are helping {name9}.')));
    platform()->invoke('gpt', $messages, ['template_vars' => $variables]);
}
ask(['name9' => $untrusted]);
