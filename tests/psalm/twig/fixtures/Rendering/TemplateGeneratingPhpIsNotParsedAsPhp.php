<?php // Psalm does not report the PHP code that a template file generates as a parse error

namespace Rendering\TemplateGeneratingPhpIsNotParsedAsPhp;

// A file, because Psalm parses files, not the templates in the code of a fixture
echo twig()->render('Rendering/class.php.twig', ['name' => 'Foo']);
