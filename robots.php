<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: text/plain; charset=UTF-8');

$base = rtrim(base_url(), '/');

$default = <<<TXT
# robots.txt for 2SB Wears
# B2B manufacturer of motorcycle leather gear and professional work gloves
# LLM-friendly site guide: {$base}/llms.txt

# Search engines and general crawlers
User-agent: *
Allow: /
Disallow: /admin
Disallow: /includes
Disallow: /search-suggest.php
Disallow: /categories/?q=
Disallow: /*?q=

# AI answer engines, assistants and LLM crawlers (content may be cited and used with attribution)
User-agent: GPTBot
User-agent: OAI-SearchBot
User-agent: ChatGPT-User
User-agent: ClaudeBot
User-agent: Claude-SearchBot
User-agent: Claude-User
User-agent: anthropic-ai
User-agent: PerplexityBot
User-agent: Perplexity-User
User-agent: Google-Extended
User-agent: Applebot
User-agent: Applebot-Extended
User-agent: meta-externalagent
User-agent: Amazonbot
User-agent: CCBot
User-agent: cohere-ai
User-agent: cohere-training-data-crawler
User-agent: DuckAssistBot
User-agent: MistralAI-User
User-agent: Bytespider
Allow: /
Disallow: /admin
Disallow: /includes
Disallow: /search-suggest.php
Disallow: /categories/?q=
Disallow: /*?q=
TXT;

$content = trim((string)setting('robots_txt', ''));
if ($content === '' || stripos($content, 'User-agent') === false) {
    $content = $default;
}

/* Keep a single Sitemap directive that always matches the current domain. */
$content = preg_replace('/^[ \t]*Sitemap:.*$/mi', '', $content) ?? $content;
$content = trim(preg_replace("/\n{3,}/", "\n\n", str_replace("\r\n", "\n", $content)) ?? $content);

/* Point crawlers to the LLM-friendly site guide when it is not already referenced. */
if (stripos($content, 'llms.txt') === false) {
    $content = "# LLM-friendly site guide: {$base}/llms.txt\n" . $content;
}

echo $content . "\n\nSitemap: {$base}/sitemap.xml\n";
