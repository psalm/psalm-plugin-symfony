<?php // A tainted template is a system prompt | Template::string('You are helping {name}. '.$untrusted)

namespace AiTemplateTainting\TaintedTemplateSystemPrompt\TemplateStringYouHelpingName;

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
$messages = new MessageBag(Message::forSystem(Template::string('You are helping {name11}. '.$untrusted)));
platform()->invoke('gpt', $messages, ['template_vars' => ['name11' => 'Fabien']]);
