<?php // With templateDirectoryArgument, the template is the one in the directory that the argument names

namespace DirectoryArgumentLocatesTemplate;

final class Renderer
{
    public static function fetch(string $directory, string $template, array $variables): string
    {
        return '';
    }
}

$untrusted = ['untrusted' => untrusted()];

// Inside and outside of the root of the templates
// error: TaintedHtml, TaintedTextWithQuotes
echo Renderer::fetch(__DIR__ . '/../templates/emails', 'welcome.html.twig', $untrusted);
// error: TaintedHtml, TaintedTextWithQuotes
echo Renderer::fetch(__DIR__ . '/../views', 'page.html.twig', $untrusted);

// Psalm cannot know the value of this constant, so the twigConstant option gives it
define('EMAILS_DIRECTORY', (string) getenv('EMAILS_DIRECTORY'));
// error: TaintedHtml, TaintedTextWithQuotes
echo Renderer::fetch(__DIR__ . EMAILS_DIRECTORY, 'goodbye.html.twig', $untrusted);

// This name is only that of a template in the root, not in the directory
echo Renderer::fetch(__DIR__ . '/../templates/emails', 'only_in_root.html.twig', $untrusted);
// This directory does not exist
echo Renderer::fetch(__DIR__ . '/../templates/missing', 'welcome.html.twig', $untrusted);
