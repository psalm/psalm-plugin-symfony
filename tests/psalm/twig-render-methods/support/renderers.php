<?php

class Renderer
{
    public function render(string $template, array $context): string
    {
        return '';
    }
}

final class OverridingRenderer extends Renderer
{
    #[\Override]
    public function render(string $template, array $context): string
    {
        return '';
    }
}

/** @psalm-pure */
final class StaticRenderer
{
    public static function fetch(string $directory, string $template, array $context): string
    {
        return '';
    }
}

/** @psalm-mutable */
final class ImpureStaticRenderer
{
    /** @psalm-impure */
    public static function fetch(string $directory, string $template, array $context): string
    {
        return '';
    }
}

/** @psalm-pure */
final class DirectoryRenderer
{
    public static function fetch(string $directory, string $template, array $context): string
    {
        return '';
    }
}

/** @psalm-pure */
interface RendererInterface
{
    /** @psalm-pure */
    public function show(string $template, array $context): string;
}

/** @psalm-pure */
final class ImplementingRenderer implements RendererInterface
{
    #[\Override]
    public function show(string $template, array $context): string
    {
        return '';
    }
}

/** @psalm-pure */
final class UnrelatedRenderer
{
    public function render(string $template, array $context): string
    {
        return '';
    }
}
