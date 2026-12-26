# Project record

## Objective

Markdown to safe HTML for PHP 8.4: escape raw HTML, check URL schemes, and provide tables, task lists and custom node-based extensions.

## Scope

In scope:

- The public API in [README.md](../README.md): `Markdown::toHtml()`, `Options`, the extension interfaces (`InlineExtension`, `BlockExtension`, `ContentBlockExtension`, `ContentParser`) and the node classes.
- ATX headings, paragraphs, emphasis, strong, inline code, fenced code, block quotes, ordered/unordered lists, links, images, autolinks and thematic breaks.
- Bundled `TableExtension` and `TaskListExtension`, both disabled by default.
- Input length and nesting limits, and URL scheme checking.

Out of scope:

- Full CommonMark conformance.
- Raw HTML pass-through (all HTML is escaped).
- Syntax highlighting.
- Features that require runtime dependencies, network, file or database I/O.

## Timeline

| Date | Event                                                 |
| ---- | ----------------------------------------------------- |
| 2026 | Repository created from the factory utility template. |

## Effort metrics

Factory record for this repository; unmeasured values are shown as "pending measurement".

| Metric                  | Value               |
| ----------------------- | ------------------- |
| Tokens (input / output) | 3670804 / 193427    |
| Hours (human)           | pending measurement |
| Cost (USD)              | 0.2554              |
