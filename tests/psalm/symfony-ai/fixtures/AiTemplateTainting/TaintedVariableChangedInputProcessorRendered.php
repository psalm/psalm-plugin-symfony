<?php // A tainted variable changed by an input processor is rendered into a system prompt

namespace AiTemplateTainting\TaintedVariableChangedInputProcessorRendered;

use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Agent\Input;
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

$messages = new MessageBag(Message::forSystem(Template::string('You are helping {name7}.'))); // error: TaintedLlmPrompt
function process(Input $input, string $name): void
{
    $input->setOptions(['template_vars' => ['name7' => $name]]);
}
process(new Input(), $untrusted);
