<?php // A system prompt without placeholders is not tainted by the variables

namespace AiTemplateTainting\SystemPromptWithoutPlaceholdersNotTainted;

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

$messages = new MessageBag(Message::forSystem(Template::string('You are a helpful assistant.')));
platform()->invoke('gpt', $messages, ['template_vars' => ['name3' => $untrusted]]);
