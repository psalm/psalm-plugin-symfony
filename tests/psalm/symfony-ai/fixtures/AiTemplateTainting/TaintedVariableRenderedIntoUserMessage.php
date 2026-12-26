<?php // A tainted variable is only rendered into a user message

namespace AiTemplateTainting\TaintedVariableRenderedIntoUserMessage;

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
    Message::forSystem(Template::string('You are a {role2} assistant.')),
    Message::ofUser(Template::string('Tell me about {topic2}')),
);
platform()->invoke('gpt', $messages, ['template_vars' => ['role2' => 'programming', 'topic2' => $untrusted]]);
