<?php // The configuration of Psalm can suppress the issue of a template that Twig cannot parse (see psalm.xml)

namespace Rendering\UnparsableTemplateCanBeSuppressed;

echo twig()->render('{{ untrusted|some_unknown_filter }}', ['untrusted' => untrusted()]);
