<?php // The property the flow of the __get of an object parameter reads is displayed

namespace TwigMagicAttributes\PropertyFlowGetObjectParameterReadsDisplayed;

/** @psalm-api */
abstract class Record
{
    /** @psalm-flow ($value) -> $this->$name */
    abstract public function set(string $name, string $value): void;

    /** @psalm-flow $this->$name -> return */
    abstract public function __get(string $name): string;

    abstract public function __isset(string $name): bool;
}

/** @psalm-suppress InvalidReturnType */
function record(): Record {}

$record = record();
$record->set('title', untrusted());
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigMagicAttributes/PropertyFlowGetObjectParameterReadsDisplayed/RecordTitleRaw/index.html.twig', ['record' => $record]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigMagicAttributes/PropertyFlowGetObjectParameterReadsDisplayed/AttributeRecordTitleRaw/index.html.twig', ['record' => $record]);
