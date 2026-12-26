# Architecture

## AST-based safe rendering

`Markdown::toHtml()` builds an AST with `Internal\Parser`, then calls `toHtml()` on each top-level node and appends one `\n`. An empty document returns an empty string.

Nodes live in `src/Node/*` and extend `Node`. Every built-in node escapes text through `Node::escape()`, which calls `htmlspecialchars($text, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8')`. Built-in nodes construct only the tags shown in their `toHtml()` methods. Raw HTML from the input is never passed through; `<` is only special for autolinks, and all other text is escaped.

A custom `Node` subclass controls its own `toHtml()`; the escaping guarantee applies to the built-in nodes and to extensions that use them.

## Parser structure

`Internal\Parser::parseLines()` tries, in order: configured block extensions, fenced code, ATX heading, thematic break, block quote, list, then paragraph. Lines are normalized from `\r\n` and `\r` to `\n` in `parseBlocks()`.

`Internal\ListMarker` reads bullet (`*`, `+`, `-`) and ordered (`1.`, `1)`) markers; indentation is measured by `Internal\Indent` with tab stops every four columns. `TaskListExtension` is special-cased in `Parser`: it is removed from the generic block-extension list and used by the list parser through `checkbox()`, so task items can hold inline Markdown and mix with plain list items.

## Inline parsing

`Internal\InlineParser` tokenizes backtick code spans, configured inline extensions, autolinks, emphasis delimiters (`*`, `_`), links and images. It uses a delimiter stack and an indexed `Internal\CodeRuns` lookup, so unmatched backticks and emphasis markers are not rescanned from the start. `ContentParser` passed to `ContentBlockExtension` is an `Internal\InlineContent` bound to the current depth.

## Extension design

`InlineExtension` receives the full inline string and a position and returns `['consumed' => int, 'node' => Node]` or `null`. `BlockExtension` receives all document lines and a line index and returns `['consumedLines' => int, 'node' => Node]` or `null`.

`ContentBlockExtension` extends `BlockExtension`; the parser calls `parseBlockWith($lines, $index, $contentParser)` instead of `parseBlock()`. `Extensions\TableExtension` uses this to parse inline Markdown in its cells; when its own `parseBlock()` is called directly, cells contain `Text` nodes with the written text.

Extensions return nodes, not HTML strings. They can therefore use the built-in escaping nodes or define a custom `Node` subclass, which then owns its `toHtml()` output.

## URL safety

`Internal\SafeUrl::isSafe()` decodes HTML entities with `html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8')`, lowercases the value, removes bytes in `\x00-\x20` and `\x7F`, and checks the scheme before the first `/`, `?` or `#`. A URL with no colon in that prefix is relative and allowed; otherwise the scheme must be `http`, `https` or `mailto`.

`InlineParser` requires a non-empty, safe destination for links and images and for autolinks. An unsafe link becomes a plain `Text` node holding its label; an unsafe image produces no node. Link and image titles are optional and are escaped when rendered.

## Limits

`Markdown::toHtml()` checks `strlen($markdown)` against `Options::$maxInputLength` and throws `InputTooLongException` when it is larger. The default is 1 MB.

`Options::$maxNesting` limits block and inline depth (default 100). In `Parser::parseLines()`, once `$depth >= maxNesting`, the remaining lines become one `Paragraph` containing their trimmed text. In `InlineParser::parse()`, when the remaining inline levels are zero, the text becomes one `Text` node. This prevents recursive descent beyond the configured depth.
