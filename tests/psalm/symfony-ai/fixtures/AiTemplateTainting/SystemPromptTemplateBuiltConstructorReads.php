<?php // A system prompt template built with its constructor reads its placeholders

namespace AiTemplateTainting\SystemPromptTemplateBuiltConstructorReads;

use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Agent\InputProcessor\SystemPromptInputProcessor;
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
$systemPrompt = new SystemPromptInputProcessor(new Template('You are helping {name5}.', 'string'));
agent()->call('What is PHP?', ['template_vars' => ['name5' => $untrusted]]);
