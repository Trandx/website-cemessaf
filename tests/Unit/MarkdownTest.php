<?php

namespace Tests\Unit;

use App\Support\Markdown;
use Tests\TestCase;

class MarkdownTest extends TestCase
{
    public function test_raw_html_and_dangerous_links_are_neutralised(): void
    {
        $html = Markdown::toHtml("Bonjour <script>alert(1)</script> <img src=x onerror=alert(1)>\n\n[clic](javascript:alert(1))");

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_external_links_open_safely(): void
    {
        $html = Markdown::toHtml('[OMS](https://www.who.int)');
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
    }

    public function test_supported_syntax_is_rendered(): void
    {
        $md = <<<'MD'
        # Titre
        ## Sous-titre

        Paragraphe avec **gras**, *italique*, ~~barré~~ et `code`.

        - point
        - [x] tâche faite

        1. premier

        > citation

        | Centre | Ville |
        | :--- | ---: |
        | CEMESSAF | Douala |

        ```php
        echo 1;
        ```

        ![Affiche](/fichiers/media/2026/01/affiche?taille=lg)
        MD;
        $html = Markdown::toHtml($md);

        foreach (['<h2>Titre</h2>', '<h2>Sous-titre</h2>', '<strong>gras</strong>', '<em>italique</em>', '<del>barré</del>', '<code>code</code>',
            '<ul>', '<ol>', '<blockquote>', '<table>', 'class="table-scroll"', 'class="language-php"', 'type="checkbox"', 'disabled', 'loading="lazy"'] as $needle) {
            $this->assertStringContainsString($needle, $html, $needle);
        }
        $this->assertStringNotContainsString('<h1', $html, 'le titre principal reste celui de la page');
    }

    /** @return array<string, array{string, string}> */
    public static function xssPayloads(): array
    {
        return [
            'script' => ['<script>alert(1)</script>', '<script'],
            'img onerror' => ['<img src=x onerror=alert(1)>', 'onerror'],
            'svg' => ['<svg onload=alert(1)>', '<svg'],
            'iframe' => ['<iframe src="https://evil.test"></iframe>', '<iframe'],
            'lien javascript' => ['[x](javascript:alert(1))', 'javascript:'],
            'lien encodé' => ['[x](jav&#x61;script:alert(1))', 'script:'],
            'lien data' => ['[x](data:text/html;base64,PHNjcmlwdD4=)', 'data:'],
            'image javascript' => ['![x](javascript:alert(1))', 'javascript:'],
            'image http externe' => ['![x](http://evil.test/a.png)', 'evil.test'],
            'style' => ['<style>body{display:none}</style>', '<style'],
            'attribut style' => ['<p style="position:fixed">x</p>', 'style='],
            'vbscript' => ['[x](vbscript:msgbox(1))', 'vbscript:'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('xssPayloads')]
    public function test_xss_payloads_are_neutralised(string $payload, string $forbidden): void
    {
        $this->assertStringNotContainsString($forbidden, Markdown::toHtml("Texte\n\n".$payload));
    }

    public function test_excerpt_is_plain_text(): void
    {
        $this->assertSame('Bonjour le monde', Markdown::excerpt("## Bonjour\n\nle **monde**"));
    }
}
