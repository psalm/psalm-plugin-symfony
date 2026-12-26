<?php // A template without placeholders returned by a static method is not tainted by the variables

namespace AiTemplateTainting\TemplateWithoutPlaceholdersReturnedStatic;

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
    public static function assistant(): Template
    {
        return Template::string('You are a helpful assistant.');
    }
}

$messages = new MessageBag(Message::forSystem(Prompts::assistant()));
platform()->invoke('gpt', $messages, ['template_vars' => ['name16' => $untrusted]]);
