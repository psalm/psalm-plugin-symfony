<?php // Another property than the one the flow of the __get of an object parameter reads is displayed | record.other

namespace TwigMagicAttributes\AnotherPropertyThanFlowGetObjectParameter\RecordOther;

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
echo twig()->render('TwigMagicAttributes/AnotherPropertyThanFlowGetObjectParameter/RecordOther/index.html.twig', ['record' => $record]);
