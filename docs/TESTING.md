# Testing

## Running

```sh
composer install
composer test
php scripts/check.php
```

## Test files

The suite lives in `tests/` under the namespace `Trysac\MarkdownSafeHtml\Tests`:

- `tests/MarkdownTest.php` — end-to-end `Markdown::toHtml()` output and newline behavior.
- `tests/BlockStructureTest.php` — ATX headings, paragraphs, fenced code blocks, block quotes, ordered/unordered and nested lists, thematic breaks, and nesting limits.
- `tests/InlineTest.php` — emphasis, strong, inline code, links, images, autolinks, escapes and delimiter rules.
- `tests/ExtensionsTest.php` — `TableExtension` and `TaskListExtension`, including alignment, escaped pipes, inline content in cells, checkboxes and the fact that both are off by default.
- `tests/OptionsTest.php` — `Options` defaults and the `tables`, `taskLists`, `maxInputLength` and `maxNesting` controls.
- `tests/SecurityTest.php` — raw HTML escaping, rejected URL schemes, accepted `http`/`https`/`mailto`/relative URLs, entity and whitespace/control-character handling, and XSS payloads.
- `tests/PerformanceTest.php` — long inputs such as repeated `[` characters and deeply nested quotes.
- `tests/ReadmeTest.php` — the code examples in `README.md` executed as written.
- `tests/TextTest.php` and `tests/TextPropertiesTest.php` — text output and seeded property checks over generated text.
