# Markdown Safe HTML

A Markdown to HTML converter for PHP 8.4. Most Markdown converters pass raw HTML through and leave cleaning to the caller; this library never emits markup it did not create itself. Raw HTML in the input is escaped, link and image URL schemes are checked, and extensions return node objects instead of HTML strings.

## Installation

Install from the repository (the package is not published):

```bash
composer config repositories.markdown-safe-html vcs https://github.com/Trysac/u735-markdown-safe-html
composer require trysac/u735-markdown-safe-html:dev-main
```

The package namespace is `Trysac\MarkdownSafeHtml`.

## Usage

```php
use Trysac\MarkdownSafeHtml\Markdown;
use Trysac\MarkdownSafeHtml\Options;

echo Markdown::toHtml('# Hi *there*');
// <h1>Hi <em>there</em></h1> (followed by one newline)

$options = new Options(tables: true, taskLists: true);
echo Markdown::toHtml("| A | B |\n| :- | -: |\n| 1 | 2 |", $options);
```

`Markdown::toHtml()` appends one `\n` after each top-level node; empty input returns an empty string.

## Public API

- `Markdown::toHtml(string $markdown, ?Options $options = null): string` converts Markdown to an HTML fragment and appends one `\n` after each top-level node. It throws `Trysac\MarkdownSafeHtml\InputTooLongException` (an `InvalidArgumentException`) when `strlen($markdown)` exceeds `Options::$maxInputLength`.
- `Options` controls the parser: `tables` and `taskLists` enable the bundled extensions (both off by default), `maxInputLength` defaults to 1 MB, and `maxNesting` defaults to 100 levels. The parser reads the extension lists through `blockExtensions()` and `inlineExtensions()`.
- `InlineExtension::parseInline(string $markdown, int $position): ?array` returns `['consumed' => int, 'node' => Node]` or `null`; the parser uses a result only when `consumed` is greater than zero.
- `BlockExtension::parseBlock(array $lines, int $index): ?array` returns `['consumedLines' => int, 'node' => Node]` or `null`.
- `ContentBlockExtension` extends `BlockExtension` with `parseBlockWith(array $lines, int $index, ContentParser $parser): ?array`; the parser calls it instead of `parseBlock()` so the block can parse inline Markdown through the supplied `ContentParser`.
- `ContentParser::parseInline(string $markdown): array` returns a list of inline `Node` objects.
- Node classes live in `Trysac\MarkdownSafeHtml\Node`; every node has `toHtml(): string`.

## Features

- ATX headings (`#` to `######`), paragraphs, emphasis, strong, inline code, fenced code blocks (` ``` ` or `~~~`, with a `language-*` class from the first word of the info string), block quotes, ordered and unordered lists, nested lists, links, images, autolinks and thematic breaks.
- Raw HTML is never passed through. Every text value is escaped with `htmlspecialchars($text, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8')` by the built-in nodes.
- Link and image destinations are validated by `SafeUrl`: relative URLs and `http`, `https`, `mailto` are allowed. The check decodes HTML entities, lowercases, removes control characters and whitespace, and treats a colon only as a scheme before the first `/`, `?` or `#`. A link with an empty or unsafe destination leaves its label as plain text; an image with an empty or unsafe destination is omitted.
- Table extension (off by default): GitHub-flavoured pipe tables. `:---:` sets `center`, `:---` sets `left`, `---:` sets `right`; cells render with the matching `class="align-*"`. Cells parse inline Markdown when the extension is used through the parser, and `\|` is a literal pipe. Extra cells are dropped and missing cells are empty.
- Task list extension (off by default): `- [x]` and `- [ ]` at the start of a bullet list item. The checkbox is rendered disabled; checked state is preserved. The item text is parsed as inline Markdown and can be followed by further blocks.
- Custom extensions: implement `InlineExtension` or `BlockExtension` and return `Node` objects, never HTML strings. Implement `ContentBlockExtension` to receive a `ContentParser` for Markdown inside the block. Built-in nodes escape all text; a custom `Node` subclass controls its own `toHtml()`.
- Input is limited by `maxInputLength` (default 1 MB) and block/inline nesting by `maxNesting` (default 100 levels). Nesting beyond the limit is rendered as text.
- Memory use grows with the number of tokens and nodes created for the input. For untrusted input under a tight `memory_limit`, lower `maxInputLength`.

Threat model and security limits: [docs/SECURITY.md](docs/SECURITY.md).

## Not supported

The following CommonMark features are intentionally left out:

- Full CommonMark conformance
- Raw HTML pass-through (all HTML is escaped)
- Setext headings, indented code blocks, link reference definitions, hard line breaks, entity references other than the decoding in URL safety checks
- Lazy continuation: every line of a quote needs `>`, and every line of a list item needs its indentation
- Tight lists: ordinary list items are parsed as blocks, so their text is rendered inside `<p>` elements
- Syntax highlighting (fenced code blocks only receive a `language-*` class)

## How to verify

```bash
composer install
composer test
php scripts/check.php
```

## License

MIT
