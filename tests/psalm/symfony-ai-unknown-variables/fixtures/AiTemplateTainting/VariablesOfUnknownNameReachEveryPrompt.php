<?php // Variables whose names are not known reach every system prompt with a placeholder

namespace AiTemplateTainting\VariablesOfUnknownNameReachEveryPrompt;

use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Message\Template;
use Symfony\AI\Platform\PlatformInterface;

/** @param array<string, string> $variables */
function ask(PlatformInterface $platform, array $variables): void
{
    $prompt = Message::forSystem(Template::string('You are helping {name}.')); // error: TaintedLlmPrompt
    $platform->invoke('gpt', new MessageBag($prompt), ['template_vars' => $variables]);
}

function askInput(PlatformInterface $platform): void
{
    ask($platform, ['name' => is_string($_GET['name']) ? $_GET['name'] : '']);
}
