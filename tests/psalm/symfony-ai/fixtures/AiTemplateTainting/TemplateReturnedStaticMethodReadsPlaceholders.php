<?php // A template returned by a static method reads the placeholders of its content

namespace AiTemplateTainting\TemplateReturnedStaticMethodReadsPlaceholders;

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

final class Prompts
{
    public static function system(): Template
    {
        return Template::string('You are helping {name15}.');
    }

    public static function assistant(): Template
    {
        return Template::string('You are a helpful assistant.');
    }
}

// error: TaintedLlmPrompt
$messages = new MessageBag(Message::forSystem(Prompts::system()), Message::forSystem(Prompts::assistant()));
platform()->invoke('gpt', $messages, ['template_vars' => ['name15' => $untrusted]]);
