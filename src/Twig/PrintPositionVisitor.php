<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Twig;

use Twig\Environment;
use Twig\Node\BlockNode;
use Twig\Node\BlockReferenceNode;
use Twig\Node\ForNode;
use Twig\Node\IfNode;
use Twig\Node\MacroNode;
use Twig\Node\ModuleNode;
use Twig\Node\Node;
use Twig\Node\PrintNode;
use Twig\Node\TextNode;
use Twig\NodeVisitor\NodeVisitorInterface;

/**
 * Finds where in the markup a template prints each value (see PrintPosition), from the text of the template before it,
 * with a small HTML tokenizer: tags, attributes, quotes, comments, the text of a script or a style, and the scheme of
 * a URL. A block starts where the template displays it, or as HTML text if the template doesn't (a block of a template
 * extending another, a macro): a position the text of the template doesn't tell is taken as HTML text.
 *
 * After a condition or a loop, the scheme of a URL is what it may be after any of its branches, or without any.
 */
final class PrintPositionVisitor implements NodeVisitorInterface
{
    private const TEXT = 0;
    private const COMMENT = 1;
    private const END_TAG = 2;
    private const TAG = 3;
    private const ATTRIBUTE_NAME = 4;
    private const AFTER_ATTRIBUTE_NAME = 5;
    private const BEFORE_VALUE = 6;
    private const UNQUOTED_VALUE = 7;
    private const SINGLE_QUOTED_VALUE = 8;
    private const DOUBLE_QUOTED_VALUE = 9;
    /** the text of a script or a style, up to its end tag */
    private const RAW_TEXT = 10;

    /**
     * The scheme of the URL of an attribute value: fixed (a path, a query, a scheme of SAFE_SCHEMES), not started,
     * started by the characters known so far, in a character reference (`&#106;`), which the attribute value decodes to
     * any character, a scheme running code (`javascript:`, `data:`, any other), or open with characters only known when
     * rendering (a printed value, a branch).
     */
    private const SCHEME_FIXED = 0;
    private const SCHEME_NOT_STARTED = 1;
    private const SCHEME_STARTED = 2;
    private const SCHEME_IN_REFERENCE = 3;
    private const SCHEME_RUNNING_CODE = 4;
    private const SCHEME_UNKNOWN = 5;

    /** The schemes a browser doesn't run code for */
    private const SAFE_SCHEMES = ['http', 'https', 'ftp', 'ftps', 'mailto', 'tel', 'sms'];

    private const WHITESPACE = " \t\n\r\x0C";

    /** The elements whose text is code */
    private const CODE_ELEMENTS = ['script', 'style'];

    private int $state = self::TEXT;

    private string $tag = '';

    private string $attribute = '';

    private int $scheme = self::SCHEME_FIXED;

    /** the characters of the scheme started so far, lowercase */
    private string $schemeStart = '';

    /** @var array<int, array{string, string}> the names and the values so far of the attributes of the start tag */
    private array $attributes = [];

    /** whether the start tag is text only so far: nothing the template prints, or may leave out, is in it */
    private bool $isStartTagText = false;

    /** @var array<int, array{int, string, string, int, string}> the body of a condition or a loop entered => the position its branches start at */
    private array $branchStarts = [];

    /** @var array<int, array{int, string}|null> the scheme after the branches of each condition and loop entered so far, null if none yet */
    private array $branchSchemes = [];

    /** @var array<string, array{int, string, string, int, string}> the position where the template displays each block */
    private array $blockStarts = [];

    /** @var \WeakMap<PrintNode, PrintPosition> */
    private \WeakMap $positions;

    public function __construct()
    {
        /** @var \WeakMap<PrintNode, PrintPosition> $positions */
        $positions = new \WeakMap();
        $this->positions = $positions;
    }

    /**
     * Where $print prints its value, null if the visitor didn't see it.
     *
     * @psalm-mutation-free
     */
    public function getPosition(PrintNode $print): ?PrintPosition
    {
        return $this->positions[$print] ?? null;
    }

    #[\Override]
    public function enterNode(Node $node, Environment $env): Node
    {
        if (isset($this->branchStarts[spl_object_id($node)])) {
            $this->setMarkupState($this->branchStarts[spl_object_id($node)]);
        }
        if (!$node instanceof TextNode && !$node instanceof PrintNode) {
            $this->isStartTagText = false;
        }

        if ($node instanceof IfNode || $node instanceof ForNode) {
            $before = $this->getMarkupState();
            // without a branch for it, nothing is printed; a loop may run its body again after itself
            $this->branchSchemes[] = $node instanceof ForNode || !$node->hasNode('else') ? [$this->scheme, $this->schemeStart] : null;
            // the body runs again where it ended, which a fixed scheme, or one running code, stays
            if ($node instanceof ForNode && self::SCHEME_FIXED !== $before[3]) {
                [$before[3], $before[4]] = self::mergeSchemes([$before[3], $before[4]], [self::SCHEME_UNKNOWN, '']);
            }
            foreach (self::getBranches($node) as $branch) {
                $this->branchStarts[spl_object_id($branch)] = $before;
            }
        } elseif ($node instanceof ModuleNode || $node instanceof MacroNode) {
            if ($node instanceof ModuleNode) {
                $this->blockStarts = [];
            }
            $this->setMarkupState([self::TEXT, '', '', self::SCHEME_FIXED, '']);
        } elseif ($node instanceof BlockReferenceNode) {
            $name = $node->getAttribute('name');
            if (\is_string($name)) {
                $this->blockStarts[$name] = $this->getMarkupState();
            }
        } elseif ($node instanceof BlockNode) {
            $name = $node->getAttribute('name');
            $this->setMarkupState(\is_string($name) && isset($this->blockStarts[$name]) ? $this->blockStarts[$name] : [self::TEXT, '', '', self::SCHEME_FIXED, '']);
        } elseif ($node instanceof TextNode) {
            $data = $node->getAttribute('data');
            $this->afterText(\is_string($data) ? $data : '');
        } elseif ($node instanceof PrintNode) {
            $this->positions[$node] = $this->getPrintPosition();
            $this->isStartTagText = false;
            $this->afterValue();
        }

        return $node;
    }

    #[\Override]
    public function leaveNode(Node $node, Environment $env): Node
    {
        $id = spl_object_id($node);
        if (isset($this->branchStarts[$id])) {
            unset($this->branchStarts[$id]);
            $last = array_key_last($this->branchSchemes);
            $scheme = [$this->scheme, $this->schemeStart];
            if (null !== $last) {
                $before = $this->branchSchemes[$last];
                $this->branchSchemes[$last] = null === $before ? $scheme : self::mergeSchemes($before, $scheme);
            }
        }

        if ($node instanceof IfNode || $node instanceof ForNode) {
            $scheme = array_pop($this->branchSchemes);
            [$this->scheme, $this->schemeStart] = null !== $scheme && $this->isInAttributeValue() ? $scheme : [self::SCHEME_FIXED, ''];
        }

        return $node;
    }

    /**
     * Not registered with Twig: it visits a parsed template, whose prints Twig's escaper (0) escaped.
     */
    #[\Override]
    public function getPriority(): int
    {
        return 10;
    }

    /**
     * @return list<Node>
     */
    private static function getBranches(IfNode|ForNode $node): array
    {
        $branches = $node->hasNode('else') ? [$node->getNode('else')] : [];
        if ($node instanceof ForNode) {
            return [$node->getNode('body'), ...$branches];
        }

        foreach ($node->getNode('tests') as $offset => $test) {
            if (1 === (int) $offset % 2) {
                $branches[] = $test;
            }
        }

        return $branches;
    }

    /**
     * The scheme a URL may have after one of two branches.
     *
     * @param array{int, string} $one
     * @param array{int, string} $other
     *
     * @return array{int, string}
     *
     * @psalm-pure
     */
    private static function mergeSchemes(array $one, array $other): array
    {
        if ($one === $other) {
            return $one;
        }

        if (self::SCHEME_RUNNING_CODE === $one[0] || self::SCHEME_RUNNING_CODE === $other[0]) {
            return [self::SCHEME_RUNNING_CODE, ''];
        }

        return [self::SCHEME_UNKNOWN, ''];
    }

    private function getPrintPosition(): PrintPosition
    {
        $isInAttributeValue = $this->isInAttributeValue();

        return new PrintPosition(
            $this->tag,
            $isInAttributeValue ? $this->attribute : '',
            self::RAW_TEXT === $this->state || ($isInAttributeValue && PrintPosition::isCodeAttribute($this->attribute)),
            $this->isInSandboxedDocument(),
            $isInAttributeValue && (self::BEFORE_VALUE === $this->state || self::SCHEME_FIXED !== $this->scheme),
            self::BEFORE_VALUE === $this->state || self::UNQUOTED_VALUE === $this->state,
            $isInAttributeValue && (self::SCHEME_RUNNING_CODE === $this->scheme || self::SCHEME_UNKNOWN === $this->scheme),
        );
    }

    /**
     * Whether the value printed is in the document (`srcdoc`) of a frame whose `sandbox` gives it an origin of its own:
     * the first one of the start tag, as browsers take it, before the document, and known from the text of the template
     */
    private function isInSandboxedDocument(): bool
    {
        if ('iframe' !== $this->tag || 'srcdoc' !== $this->attribute || !$this->isInAttributeValue() || !$this->isStartTagText) {
            return false;
        }

        foreach ($this->attributes as [$name, $value]) {
            if ('sandbox' === $name) {
                // a character reference may be a part of `allow-same-origin`
                return !str_contains($value, '&') && 0 === preg_match('#(?:^|[ \t\n\r\f])allow-same-origin(?:$|[ \t\n\r\f])#iD', $value);
            }
        }

        return false;
    }

    /**
     * @psalm-mutation-free
     */
    private function isInAttributeValue(): bool
    {
        return \in_array($this->state, [self::BEFORE_VALUE, self::UNQUOTED_VALUE, self::SINGLE_QUOTED_VALUE, self::DOUBLE_QUOTED_VALUE], true);
    }

    /**
     * @return array{int, string, string, int, string}
     *
     * @psalm-mutation-free
     */
    private function getMarkupState(): array
    {
        return [$this->state, $this->tag, $this->attribute, $this->scheme, $this->schemeStart];
    }

    /**
     * @param array{int, string, string, int, string} $position
     */
    private function setMarkupState(array $position): void
    {
        [$this->state, $this->tag, $this->attribute, $this->scheme, $this->schemeStart] = $position;
        $this->isStartTagText = false;
    }

    /**
     * A printed value starts an unquoted attribute value, and stays in where it is printed: escaped, it has no `<` nor
     * quotes. What it holds of the scheme of a URL is only known when rendering: it may be empty, or end with letters.
     */
    private function afterValue(): void
    {
        if (self::BEFORE_VALUE === $this->state) {
            $this->state = self::UNQUOTED_VALUE;
            $this->scheme = self::SCHEME_UNKNOWN;
            $this->schemeStart = '';
        } elseif ($this->isInAttributeValue() && self::SCHEME_FIXED !== $this->scheme && self::SCHEME_RUNNING_CODE !== $this->scheme) {
            $this->scheme = self::SCHEME_UNKNOWN;
            $this->schemeStart = '';
        }
    }

    private function afterText(string $text): void
    {
        $length = \strlen($text);
        for ($i = 0; $i < $length; ++$i) {
            $char = $text[$i];
            $isWhitespace = false !== strpbrk($char, self::WHITESPACE);
            switch ($this->state) {
                case self::RAW_TEXT:
                    if ('<' === $char && 0 === substr_compare($text, '</'.$this->tag, $i, \strlen($this->tag) + 2, true)) {
                        $this->state = self::END_TAG;
                        $i += \strlen($this->tag) + 1;
                    }
                    break;

                case self::TEXT:
                    if ('<' !== $char) {
                        break;
                    }
                    if (0 === substr_compare($text, '<!--', $i, 4)) {
                        $this->state = self::COMMENT;
                        $i += 3;
                    } elseif ('/' === substr($text, $i + 1, 1)) {
                        $this->state = self::END_TAG;
                    } elseif (ctype_alpha(substr($text, $i + 1, 1))) {
                        $nameLength = strspn($text, 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789:-', $i + 1);
                        $this->tag = strtolower(substr($text, $i + 1, $nameLength));
                        $this->state = self::TAG;
                        $this->attributes = [];
                        $this->isStartTagText = true;
                        $i += $nameLength;
                    }
                    break;

                case self::COMMENT:
                    if (0 === substr_compare($text, '-->', $i, 3)) {
                        $this->state = self::TEXT;
                        $i += 2;
                    }
                    break;

                case self::END_TAG:
                    if ('>' === $char) {
                        $this->state = self::TEXT;
                    }
                    break;

                case self::TAG:
                case self::AFTER_ATTRIBUTE_NAME:
                    if ('>' === $char) {
                        $this->endStartTag();
                    } elseif ('/' === $char) {
                        $this->state = self::TAG;
                    } elseif ('=' === $char && self::AFTER_ATTRIBUTE_NAME === $this->state) {
                        $this->state = self::BEFORE_VALUE;
                    } elseif (!$isWhitespace) {
                        $this->state = self::ATTRIBUTE_NAME;
                        $this->attribute = strtolower($char);
                        $this->attributes[] = [$this->attribute, ''];
                    }
                    break;

                case self::ATTRIBUTE_NAME:
                    if ('=' === $char) {
                        $this->state = self::BEFORE_VALUE;
                    } elseif ($isWhitespace) {
                        $this->state = self::AFTER_ATTRIBUTE_NAME;
                    } elseif ('/' === $char) {
                        $this->state = self::TAG;
                    } elseif ('>' === $char) {
                        $this->endStartTag();
                    } else {
                        $this->attribute .= strtolower($char);
                        $this->attributes[\count($this->attributes) - 1][0] = $this->attribute;
                    }
                    break;

                case self::BEFORE_VALUE:
                    if ('"' === $char || "'" === $char) {
                        $this->state = '"' === $char ? self::DOUBLE_QUOTED_VALUE : self::SINGLE_QUOTED_VALUE;
                        $this->scheme = self::SCHEME_NOT_STARTED;
                        $this->schemeStart = '';
                    } elseif ('>' === $char) {
                        $this->endStartTag();
                    } elseif (!$isWhitespace) {
                        $this->state = self::UNQUOTED_VALUE;
                        $this->scheme = self::SCHEME_NOT_STARTED;
                        $this->schemeStart = '';
                        $this->afterValueCharacter($char);
                    }
                    break;

                case self::UNQUOTED_VALUE:
                    if ($isWhitespace) {
                        $this->state = self::TAG;
                    } elseif ('>' === $char) {
                        $this->endStartTag();
                    } else {
                        $this->afterValueCharacter($char);
                    }
                    break;

                default:
                    if ($char === (self::DOUBLE_QUOTED_VALUE === $this->state ? '"' : "'")) {
                        $this->state = self::TAG;
                    } else {
                        $this->afterValueCharacter($char);
                    }
            }

            if (!\in_array($this->state, [self::UNQUOTED_VALUE, self::SINGLE_QUOTED_VALUE, self::DOUBLE_QUOTED_VALUE], true)) {
                $this->scheme = self::SCHEME_FIXED;
                $this->schemeStart = '';
            }
        }
    }

    /**
     * The text of a script or a style is code up to its end tag.
     */
    private function endStartTag(): void
    {
        $this->state = \in_array($this->tag, self::CODE_ELEMENTS, true) ? self::RAW_TEXT : self::TEXT;
    }

    private function afterValueCharacter(string $char): void
    {
        $this->attributes[\count($this->attributes) - 1][1] .= $char;
        $this->afterSchemeCharacter($char);
    }

    /**
     * Browsers drop the whitespace and control characters a URL starts with, and the tabs and line breaks in it: a
     * scheme is letters, then letters, digits, `+`, `-` or `.`, up to a `:`. Only SAFE_SCHEMES fix it: after any other
     * scheme, what follows may be code. The attribute value decodes a character reference (`&#106;`, `&colon;`) first,
     * to any character: it leaves the scheme open, and the character ending it is read as if after a letter. A
     * character that isn't ASCII leaves it open too, as in Psalm's StringContext.
     */
    private function afterSchemeCharacter(string $char): void
    {
        if (self::SCHEME_FIXED === $this->scheme || self::SCHEME_RUNNING_CODE === $this->scheme || "\t" === $char || "\n" === $char || "\r" === $char) {
            return;
        }

        if ('&' === $char) {
            $this->scheme = self::SCHEME_IN_REFERENCE;
            $this->schemeStart .= $char;

            return;
        }

        if (\ord($char) >= 0x80) {
            $this->scheme = self::SCHEME_UNKNOWN === $this->scheme ? $this->scheme : self::SCHEME_STARTED;
            $this->schemeStart .= $char;

            return;
        }

        if (self::SCHEME_IN_REFERENCE === $this->scheme) {
            if (ctype_alnum($char) || '#' === $char || ';' === $char) {
                $this->schemeStart .= $char;
                if (';' === $char) {
                    $this->scheme = self::SCHEME_STARTED;
                }

                return;
            }

            $this->scheme = self::SCHEME_STARTED;
        }

        $isSchemeCharacter = ctype_alnum($char) || '+' === $char || '-' === $char || '.' === $char;
        if (self::SCHEME_NOT_STARTED === $this->scheme || self::SCHEME_UNKNOWN === $this->scheme) {
            // what was before may still be nothing
            if (\ord($char) <= 0x20) {
                return;
            }

            if (self::SCHEME_NOT_STARTED === $this->scheme) {
                $this->scheme = ctype_alpha($char) ? self::SCHEME_STARTED : self::SCHEME_FIXED;
                $this->schemeStart = ctype_alpha($char) ? strtolower($char) : '';

                return;
            }

            if ($isSchemeCharacter) {
                return;
            }
        } elseif ($isSchemeCharacter) {
            $this->schemeStart .= strtolower($char);

            return;
        }

        if (':' === $char) {
            $this->scheme = self::SCHEME_STARTED === $this->scheme && \in_array($this->schemeStart, self::SAFE_SCHEMES, true)
                ? self::SCHEME_FIXED
                : self::SCHEME_RUNNING_CODE;
        } else {
            $this->scheme = self::SCHEME_FIXED;
        }
        $this->schemeStart = '';
    }
}
