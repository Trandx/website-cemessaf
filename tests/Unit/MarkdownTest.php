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
}
