<?php // An attribute provider of another plugin gives attributes that Twig finds nothing for in the object

namespace AttributeProviderGivesAttributes;

final class User { public string $name = ''; }

$user = new User();
$user->name = untrusted();

// AccessorProvider.php gives for `title` what get_title() returns
final class Doc
{
    private string $value = '';
    public function set(string $value): void { $this->value = $value; }
    public function get_title(): string { return $this->value; }
    public function get_user(): User { return new User(); }
}

$doc = new Doc();
$doc->set(untrusted());
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ doc.title|raw }}', ['doc' => $doc]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ doc.user.name|raw }}', ['doc' => $doc]);

// There is no get_other()
echo twig()->render('{{ doc.other|raw }}', ['doc' => $doc]);
