<?php // A variable given to a call reaches the system prompts that have a placeholder with its name

namespace AiTemplateTainting\VariablesReachTemplatesThatReadThem;

use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Agent\Input;
use Symfony\AI\Agent\InputProcessor\SystemPromptInputProcessor;
use Symfony\AI\Platform\Event\InvocationEvent;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Message\Template;
use Symfony\AI\Platform\PlatformInterface;

final class Prompts
{
    public static function withPlaceholder(): Template { return Template::string('You are helping {customer}.'); }

    public static function withoutPlaceholder(): Template { return Template::string('You are a helpful assistant.'); }
}

// Templates of the whole suite share the variables, so each case has a name of its own
function ask(PlatformInterface $platform, AgentInterface $agent, Input $input, InvocationEvent $event): void
{
    $untrusted = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';

    // Every method that takes the variables
    $prompt = Message::forSystem(Template::string('You are helping {user}.')); // error: TaintedLlmPrompt
    $platform->invoke('gpt', new MessageBag($prompt), ['template_vars' => ['user' => $untrusted]]);

    $prompt = Message::forSystem(Template::string('Answer in {language}.')); // error: TaintedLlmPrompt
    $agent->call(new MessageBag($prompt), options: ['template_vars' => ['language' => $untrusted]]);

    $prompt = Message::forSystem(Template::string('You work for {company}.')); // error: TaintedLlmPrompt
    $input->setOptions(['template_vars' => ['company' => $untrusted]]);

    $prompt = Message::forSystem(Template::string('You live in {city}.')); // error: TaintedLlmPrompt
    $event->setOptions(['template_vars' => ['city' => $untrusted]]);

    // Every way to make a template
    $prompt = new SystemPromptInputProcessor(new Template('You sell {product}.', 'string')); // error: TaintedLlmPrompt
    $agent->call('What is PHP?', ['template_vars' => ['product' => $untrusted]]);

    $prompt = Message::forSystem(Prompts::withPlaceholder()); // error: TaintedLlmPrompt
    $platform->invoke('gpt', new MessageBag($prompt), ['template_vars' => ['customer' => $untrusted]]);

    // A placeholder with a dot reads a key of the variable
    $prompt = Message::forSystem(Template::string('You are helping {author.name}.')); // error: TaintedLlmPrompt
    $platform->invoke('gpt', new MessageBag($prompt), ['template_vars' => ['author' => ['name' => $untrusted]]]);

    // An expression can read every variable, also those of the other calls
    $prompt = Message::forSystem(Template::expression('"You are helping " ~ reader')); // error: TaintedLlmPrompt
    $platform->invoke('gpt', new MessageBag($prompt), ['template_vars' => ['reader' => $untrusted]]);

    // The user may write what a user message says, and the variable of the system prompt is safe
    $prompt = Message::forSystem(Template::string('You are a {role} assistant.'));
    $question = Message::ofUser(Template::string('Tell me about {topic}'));
    $platform->invoke('gpt', new MessageBag($prompt, $question), ['template_vars' => ['role' => 'programming', 'topic' => $untrusted]]);

    // Without a placeholder, the prompt reads no variable
    $prompt = Message::forSystem(Template::string('You are a helpful assistant.'));
    $platform->invoke('gpt', new MessageBag($prompt), ['template_vars' => ['unused' => $untrusted]]);
    $prompt = Message::forSystem(Prompts::withoutPlaceholder());
    $platform->invoke('gpt', new MessageBag($prompt), ['template_vars' => ['unused' => $untrusted]]);
}
