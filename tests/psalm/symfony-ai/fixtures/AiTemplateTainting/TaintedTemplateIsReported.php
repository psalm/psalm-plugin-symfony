<?php // Input in the template of a system prompt is reported, whatever its variables hold

namespace AiTemplateTainting\TaintedTemplateIsReported;

use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\Template;

$untrusted = is_string($_GET['untrusted']) ? $_GET['untrusted'] : '';

Message::forSystem(Template::string($untrusted)); // error: TaintedLlmPrompt
Message::forSystem(Template::string('You are helping {name}. '.$untrusted)); // error: TaintedLlmPrompt
Message::forSystem(Template::expression($untrusted)); // error: TaintedLlmPrompt
Message::forSystem(new Template('You are helping {name}. '.$untrusted, 'string')); // error: TaintedLlmPrompt
