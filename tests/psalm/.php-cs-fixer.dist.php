<?php

// Whitespace only. Other rules of the plugin's own code change what a fixture tests, such as the imports that an
// assertType() resolves its type with, or move its title off the first line.

$finder = PhpCsFixer\Finder::create()
    ->in(__DIR__)
    ->notPath(['~^[^/]+/(cache|var)/~', '~/url_generating_routes\.php$~', '~^php-8\.5/~']) // generated, or newer syntax than the fixer may run on
    ->name('*.php');

return (new PhpCsFixer\Config())
    ->setFinder($finder)
    ->setRules([
        'align_multiline_comment' => true,
        'array_indentation' => true,
        'indentation_type' => true,
        'line_ending' => true,
        'no_extra_blank_lines' => true,
        'no_trailing_whitespace' => true,
        'no_whitespace_in_blank_line' => true,
        'phpdoc_indent' => true,
        'single_blank_line_at_eof' => true,
        'statement_indentation' => true,
    ]);
