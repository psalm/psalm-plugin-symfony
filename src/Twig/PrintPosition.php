<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Twig;

use Psalm\Type\TaintKind;

/**
 * Where in the markup a template prints a value (see PrintPositionVisitor), and the taints the value is a sink for there,
 * given its escapings. Twig's autoescaping escapes for HTML text wherever the value is printed, which is not enough:
 *
 * - in a `<script>` or a `<style>`, and in an event handler (`on...`), `style` or `srcdoc` attribute, the value is code,
 *   unless escaped with the `js` or `css` strategy: escaped for HTML, it is still code, and the browser decodes the
 *   entities of an attribute before running it (`&#039;` is a quote again). The document of a frame whose sandbox gives
 *   it an origin of its own is HTML escaped for an attribute: it can't reach the page;
 * - at the start of the URL of a link, a form or a frame, before its scheme is fixed, or after a scheme running code,
 *   the value can be (or be part of) a `javascript:` URL, unless escaped with the `url` strategy, which encodes the `:`;
 * - in an unquoted attribute value, whitespace ends the value, unless escaped with `html_attr`, `html_attr_relaxed`,
 *   `js`, `css` or `url`, which encode it.
 *
 * The sinks are on the value before its escapings, which don't keep it from them. A value printed raw already reaches
 * the HTML sink of what the template outputs, so in code only an escaped value gets a sink of its own.
 *
 * @psalm-immutable
 */
final class PrintPosition
{
    /** The attributes whose value is code, or markup, but for the event handlers (`on...`) */
    private const CODE_ATTRIBUTES = ['style', 'srcdoc'];

    /** The attributes of each tag whose URL runs code with the `javascript:` scheme, as Psalm's StringContext */
    private const SCRIPT_URL_ATTRIBUTES = [
        'a' => ['href', 'xlink:href'],
        'area' => ['href'],
        'form' => ['action'],
        'button' => ['formaction'],
        'input' => ['formaction'],
        'iframe' => ['src'],
        'frame' => ['src'],
    ];

    /** The escaping strategies keeping a value in a quoted attribute value */
    private const ATTRIBUTE_STRATEGIES = ['html', 'html_attr', 'html_attr_relaxed'];

    /** The escaping strategies keeping a value from being code */
    private const CODE_STRATEGIES = ['js', 'css'];

    /** The escaping strategies keeping a value in an unquoted attribute value */
    private const UNQUOTED_STRATEGIES = ['html_attr', 'html_attr_relaxed', 'js', 'css', 'url'];

    /**
     * @param bool $isInCode               whether the value is in a script, a style, or an attribute value that is code
     * @param bool $isInSandboxedDocument  whether the value is in the document of a frame whose sandbox isolates it
     * @param bool $isSchemeOpen           whether the value may be (or be part of) the scheme of a URL, or follows a
     *                                     scheme running code
     * @param bool $isInUnquotedValue      whether the value is (or starts) an unquoted attribute value
     * @param bool $isAfterUnknownScheme   whether the value follows a scheme running code, or text only known when
     *                                     rendering, in a URL: a start of its own doesn't keep it from being code
     */
    public function __construct(
        private readonly string $tag,
        private readonly string $attribute,
        private readonly bool $isInCode,
        private readonly bool $isInSandboxedDocument,
        private readonly bool $isSchemeOpen,
        private readonly bool $isInUnquotedValue,
        private readonly bool $isAfterUnknownScheme,
    ) {
    }

    /**
     * Whether the sinks of the value printed here take back the `url_scheme` taint that a start of the value's own
     * removed (`'/users/'.$name`, see Psalm's TaintShadows): after a scheme running code, it is code anyway
     *
     * @psalm-mutation-free
     */
    public function isAfterUnknownScheme(): bool
    {
        return $this->isAfterUnknownScheme;
    }

    /**
     * The taints a value printed here is a sink for, given the strategies of its escapings, the outermost first (null for
     * one only known when rendering): none for a value printed raw
     *
     * @param list<string|null> $strategies
     */
    public function getSinkTaints(array $strategies): int
    {
        $isInCode = $this->isInCode
            && !(self::hasStrategy($strategies, self::ATTRIBUTE_STRATEGIES) && $this->isInSandboxedDocument);

        if ($isInCode) {
            return [] !== $strategies && !self::hasStrategy($strategies, self::CODE_STRATEGIES)
                ? TaintKind::INPUT_HTML | TaintKind::INPUT_HAS_QUOTES
                : 0;
        }

        $taints = 0;
        if ($this->isSchemeOpen
            && \in_array($this->attribute, self::SCRIPT_URL_ATTRIBUTES[$this->tag] ?? [], true)
            && !self::hasStrategy($strategies, ['url'])
        ) {
            $taints |= TaintKind::INPUT_URL_SCHEME;
        }

        if ($this->isInUnquotedValue && !self::hasStrategy($strategies, self::UNQUOTED_STRATEGIES)) {
            $taints |= TaintKind::INPUT_HTML_ATTRIBUTE;
        }

        return $taints;
    }

    /**
     * Whether $attribute of a tag is code
     *
     * @psalm-pure
     */
    public static function isCodeAttribute(string $attribute): bool
    {
        return str_starts_with($attribute, 'on') || \in_array($attribute, self::CODE_ATTRIBUTES, true);
    }

    /**
     * Whether one of the escapings has one of the strategies $safe
     *
     * @param list<string|null> $strategies
     * @param list<string>      $safe
     *
     * @psalm-pure
     */
    private static function hasStrategy(array $strategies, array $safe): bool
    {
        foreach ($strategies as $strategy) {
            if (null !== $strategy && \in_array($strategy, $safe, true)) {
                return true;
            }
        }

        return false;
    }
}
