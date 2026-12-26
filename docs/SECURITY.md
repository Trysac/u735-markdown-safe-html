# Security notes

## Threat model

The library is a pure in-memory transformer. It reads no files, opens no sockets and runs no shell commands.

**Defended**

- Raw HTML is never passed through. Every built-in node escapes text with `htmlspecialchars($text, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8')`; `<script>` in input becomes `&lt;script&gt;` in output.
- Link and image destinations are checked by `Internal\SafeUrl::isSafe()`: relative URLs and `http`, `https`, `mailto` are allowed; any other scheme is rejected. The check decodes HTML entities (`ENT_QUOTES | ENT_HTML5`), lowercases, removes bytes `\x00-\x20` and `\x7F`, and only treats a colon before the first `/`, `?` or `#` as a scheme.
- An unsafe link leaves the label as plain text; an unsafe image is omitted.
- Input length is limited by `Options::$maxInputLength` (default 1 MB); `Markdown::toHtml()` throws `InputTooLongException` when `strlen($markdown)` exceeds it.
- Nesting is limited by `Options::$maxNesting` (default 100). At the block limit, remaining lines become one `Paragraph` of text; at the inline limit, remaining inline text becomes a `Text` node.
- Extensions return `Node` objects, not HTML strings. Built-in nodes escape their text. The parser calls extensions in the order supplied.

**Not defended**

- Safe-scheme URLs (`http`, `https`, `mailto`) and relative URLs are not inspected for hostile destinations; the caller decides whether such links are acceptable.
- A custom extension that defines its own `Node` subclass controls that node's `toHtml()` and can return arbitrary HTML. Only built-in nodes and extensions that use them inherit the escaping guarantee.
- The output is an HTML fragment, not a complete document. The caller must place it in a page with an appropriate Content-Security-Policy and escaping context.
- Inputs below `maxInputLength` and `maxNesting` still consume memory and CPU proportional to their size; set lower limits for untrusted input.
- No authentication, authorization, network, file or database access is performed.

Repository and release process defenses:

- Standard library only, with no runtime dependencies; `composer.lock` is committed, Composer plugins are disabled (`allow-plugins: false`), `composer audit` and OSV-Scanner check locked packages, and Dependabot runs weekly.
- `gitleaks` scans for secrets locally and in CI; `.env` and `auth.json` files are never committed.
- PHPStan runs at level max with the strict rules, every file uses `declare(strict_types=1)`, and the factory Semgrep rules are not silenced.
- GitHub Actions are pinned by commit SHA with minimal workflow permissions.

## Publishing

Releases are git tags; publishing on Packagist needs an account linked to this repository, whose credentials are never stored in the repository.

To report a vulnerability, see [SECURITY.md](../SECURITY.md).
