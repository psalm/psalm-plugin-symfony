<?php // A __get with a @psalm-flow gives the property that the template names, and no other one

namespace Get\FlowOfGetReadsNamedProperty;

abstract class Record
{
    /** @psalm-flow ($value) -> $this->$name */
    abstract public function set(string $name, string $value): void;

    /** @psalm-flow $this->$name -> return */
    abstract public function __get(string $name): string;

    abstract public function __isset(string $name): bool;
}

function name(Record $record): void
{
    $record->set('title', untrusted());
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ record.title|raw }}', ['record' => $record]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ attribute(record, "title")|raw }}', ['record' => $record]);
    echo twig()->render('{{ record.other|raw }}', ['record' => $record]);
}

// The same methods, for classes that must not share what is set
trait Properties
{
    /** @psalm-flow ($value) -> $this->$name */
    abstract public function set(string $name, string $value): void;

    /** @psalm-flow $this->$name -> return */
    abstract public function __get(string $name): string;

    abstract public function __isset(string $name): bool;
}

// A number is a name like others, although PHP turns it into an integer where it is the key of an array.
// Nothing sets the property `0` here
abstract class SetOther { use Properties; }

function otherNumber(SetOther $object): void
{
    $object->set('other', untrusted());
    $object->set('1', untrusted());
    echo twig()->render('{{ object.0|raw }}', ['object' => $object]);
}

// What is set through a class can be read through its parent and its children, since the object may be of both classes.
// Each case has classes of its own, since the property is that of the class and not of the object
abstract class SetOnParent { use Properties; }
abstract class ChildOfSetOnParent extends SetOnParent {}

function setOnParent(SetOnParent $parent, ChildOfSetOnParent $child): void
{
    $parent->set('0', untrusted());
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ object.0|raw }}', ['object' => $parent]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ object.0|raw }}', ['object' => $child]);
}

abstract class ParentOfSetOnChild { use Properties; }
abstract class SetOnChild extends ParentOfSetOnChild {}

function setOnChild(ParentOfSetOnChild $parent, SetOnChild $child): void
{
    $child->set('0', untrusted());
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ object.0|raw }}', ['object' => $parent]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ object.0|raw }}', ['object' => $child]);
}

// A property set under a name that the analysis does not know may be any
abstract class SetUnknownOnParent { use Properties; }
abstract class ChildOfSetUnknownOnParent extends SetUnknownOnParent {}

function setUnknownOnParent(SetUnknownOnParent $parent, ChildOfSetUnknownOnParent $child, string $unknownName): void
{
    $parent->set($unknownName, untrusted());
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ object.0|raw }}', ['object' => $parent]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ object.0|raw }}', ['object' => $child]);
}

abstract class ParentOfSetUnknownOnChild { use Properties; }
abstract class SetUnknownOnChild extends ParentOfSetUnknownOnChild {}

function setUnknownOnChild(ParentOfSetUnknownOnChild $parent, SetUnknownOnChild $child, string $unknownName): void
{
    $child->set($unknownName, untrusted());
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ object.0|raw }}', ['object' => $parent]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ object.0|raw }}', ['object' => $child]);
}
