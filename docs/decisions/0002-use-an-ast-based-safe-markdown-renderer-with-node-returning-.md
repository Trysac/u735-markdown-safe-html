# Use an AST-based safe Markdown renderer with node-returning extensions

Status: accepted (generated, pending human review)

## Context

The specification requires that raw HTML is escaped, URL schemes are checked, and extensions cannot emit unescaped markup. A direct regex-based translation to HTML would risk injection through extension output. We needed a design that enforces safety by construction.

## Decision

Parse Markdown into a tree of node objects (Text, Emphasis, Strong, Heading, etc.). Each node has a toHtml() method that escapes its text using htmlspecialchars. Extensions implement InlineExtension or BlockExtension and return node objects; they never return strings of HTML. The renderer concatenates node output, so any text inserted by an extension is automatically escaped.

## Consequences

Safety is enforced by the architecture: raw HTML cannot appear unescaped because every text piece goes through Text::toHtml(); dangerous URLs are filtered before creating Link or Image nodes. The parser is more complex than a regex pipeline, but the node abstraction makes extensions simple and safe.
