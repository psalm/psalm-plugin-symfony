<?php // Untainted variables are rendered into a system prompt

namespace AiTemplateTainting\UntaintedVariablesRenderedIntoSystemPrompt;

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

$messages = new MessageBag(Message::forSystem(Template::string('You are helping {name17}.')));
platform()->invoke('gpt', $messages, ['template_vars' => ['name17' => 'Fabien']]);
