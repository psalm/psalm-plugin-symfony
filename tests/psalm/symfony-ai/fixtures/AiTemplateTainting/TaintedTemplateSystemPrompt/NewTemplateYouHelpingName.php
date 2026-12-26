<?php // A tainted template is a system prompt | new Template('You are helping {name}. '.$untrusted, 'string')

namespace AiTemplateTainting\TaintedTemplateSystemPrompt\NewTemplateYouHelpingName;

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
$messages = new MessageBag(Message::forSystem(new Template('You are helping {name14}. '.$untrusted, 'string')));
platform()->invoke('gpt', $messages, ['template_vars' => ['name14' => 'Fabien']]);
