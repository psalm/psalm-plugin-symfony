<?php // A tainted template is a system prompt | Template::expression($untrusted)

namespace AiTemplateTainting\TaintedTemplateSystemPrompt\TemplateExpressionUntrusted;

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

$messages = new MessageBag(Message::forSystem(Template::expression($untrusted))); // error: TaintedLlmPrompt
platform()->invoke('gpt', $messages, ['template_vars' => ['name13' => 'Fabien']]);
