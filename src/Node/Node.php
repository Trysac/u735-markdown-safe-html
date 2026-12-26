<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Node;

/**
 * Base class for all Markdown AST nodes.
 *
 * Every node must know how to render itself to safe HTML. Text content is
 * escaped with htmlspecialchars to prevent injection of raw markup.
 */
abstract class Node
{
    /**
     * Render this node to an HTML string.
     */
    abstract public function toHtml(): string;

    /**
     * Escape text for safe inclusion in HTML.
     *
     * @param string $text raw text
     *
     * @return string escaped text
     */
    protected function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Render a list of child nodes and concatenate their HTML.
     *
     * @param list<Node> $children
     *
     * @return string concatenated HTML
     */
    protected function renderChildren(array $children): string
    {
        $html = '';
        foreach ($children as $child) {
            $html .= $child->toHtml();
        }

        return $html;
    }
}
