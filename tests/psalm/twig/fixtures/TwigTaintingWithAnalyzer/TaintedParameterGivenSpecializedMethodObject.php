<?php // A tainted parameter given to a specialized method of an object parameter returning it is displayed with only the raw filter

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenSpecializedMethodObject;

/**
 * @psalm-api
 * @psalm-immutable
 */
final class Organization
{
    public string $id = '';

    /** @psalm-taint-specialize */
    public function getUrl(string $section): string
    {
        return '/organization/'.$this->id.'/'.$section;
    }
}

$organization = new Organization();
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenSpecializedMethodObject/index.html.twig', [
    'organization' => $organization,
    'url' => $organization->getUrl('literal'),
    'untrusted' => $_GET['untrusted'],
]);
