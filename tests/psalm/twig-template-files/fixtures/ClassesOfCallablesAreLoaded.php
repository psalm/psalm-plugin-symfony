<?php // Psalm loads the classes whose methods templates call, even if no PHP file of the project names them

namespace ClassesOfCallablesAreLoaded;

// The library declares that the filter escapes
echo twig()->render('escaped.html.twig', ['untrusted' => untrusted()]);

// A closure has no class to load
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('raw.html.twig', ['untrusted' => untrusted()]);
