<?php // What a generator yields or returns is displayed with only the raw filter through the method giving it back

namespace TwigTaintingWithAnalyzer\WhatGeneratorYieldsReturnsDisplayedRawFilter;

/**
 * @return \Generator<int, mixed, mixed, mixed>
 * @psalm-capabilities read-globals
 */
function generate(): \Generator
{
    yield $_GET['yielded'];

    return $_GET['returned'];
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/WhatGeneratorYieldsReturnsDisplayedRawFilter/GetReturn/index.html.twig', ['generator' => generate()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/WhatGeneratorYieldsReturnsDisplayedRawFilter/Current/index.html.twig', ['generator' => generate()]);
