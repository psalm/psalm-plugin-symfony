<?php // An expression system prompt reads every variable

namespace AiTemplateTainting\ExpressionSystemPromptReadsEveryVariable;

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
$messages = new MessageBag(Message::forSystem(Template::expression('"You are helping " ~ name10')));
platform()->invoke('gpt', $messages, ['template_vars' => ['name10' => $untrusted]]);
