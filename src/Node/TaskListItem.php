<?php

declare(strict_types=1);

namespace Trysac\MarkdownSafeHtml\Node;

/**
 * Represents a task list item (`- [ ]` or `- [x]`).
 */
final class TaskListItem extends ListItem
{
    /**
     * Create a task list item node.
     *
     * @param list<Node> $children child block nodes
     * @param bool $checked whether the task is checked
     */
    public function __construct(
        array $children,
        private readonly bool $checked
    ) {
        parent::__construct($children);
    }

    /**
     * Render the task list item with a disabled checkbox.
     */
    public function toHtml(): string
    {
        $checkbox = '<input type="checkbox" disabled';
        if ($this->checked) {
            $checkbox .= ' checked';
        }
        $checkbox .= ' />';

        return '<li class="task-list-item">' . $checkbox . ' ' . $this->renderChildren($this->children) . '</li>';
    }
}
