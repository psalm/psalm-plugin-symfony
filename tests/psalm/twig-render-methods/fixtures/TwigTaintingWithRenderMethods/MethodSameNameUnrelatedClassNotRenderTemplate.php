<?php // A method of the same name of an unrelated class does not render a template

namespace TwigTaintingWithRenderMethods\MethodSameNameUnrelatedClassNotRenderTemplate;

$untrusted = $_GET['untrusted'];
echo (new \UnrelatedRenderer())->render('TwigTaintingWithRenderMethods/MethodSameNameUnrelatedClassNotRenderTemplate/index.html.twig', ['untrusted' => $untrusted]);
