<?php // A tainted variable is rendered into a system prompt

namespace AiTemplateTainting\TaintedVariableRenderedIntoSystemPrompt;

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

$messages = new MessageBag(
    Message::forSystem(Template::string('You are helping {name1}.')), // error: TaintedLlmPrompt
    Message::ofUser('What is PHP?'),
);
platform()->invoke('gpt', $messages, ['template_vars' => ['name1' => $untrusted]]);
