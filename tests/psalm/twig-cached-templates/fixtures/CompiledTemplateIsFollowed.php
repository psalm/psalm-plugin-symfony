<?php // With the twigCachePath option, a render call prints what the PHP code of the compiled template prints

namespace CompiledTemplateIsFollowed;

$untrusted = ['untrusted' => untrusted()];

twig()->render('raw.html.twig', $untrusted); // error: TaintedHtml, TaintedTextWithQuotes
twig()->render('escaped.html.twig', $untrusted);
twig()->render('without_variables.html.twig');
