<?php // A tainted variable is given to an agent as a named argument

namespace AiTemplateTainting\TaintedVariableGivenAgentNamedArgument;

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

agent()->call(
    new MessageBag(Message::forSystem(Template::string('Answer in {language4}.'))), // error: TaintedLlmPrompt
    options: ['template_vars' => ['language4' => $untrusted]],
);
