<?php // A dotted placeholder reads the variable holding its object

namespace AiTemplateTainting\DottedPlaceholderReadsVariableHoldingObject;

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

// error: TaintedLlmPrompt
$messages = new MessageBag(Message::forSystem(Template::string('You are helping {user6.name}.')));
platform()->invoke('gpt', $messages, ['template_vars' => ['user6' => ['name6' => $untrusted]]]);
