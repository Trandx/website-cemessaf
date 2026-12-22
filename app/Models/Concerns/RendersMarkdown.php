<?php

namespace App\Models\Concerns;

use App\Support\Markdown;

/**
 * Rend en HTML sûr un champ rédigé en Markdown.
 * Le HTML brut saisi est supprimé et les liens dangereux neutralisés (anti-XSS).
 */
trait RendersMarkdown
{
    public function html(string $attribute = 'body'): string
    {
        return Markdown::toHtml($this->{$attribute});
    }
}
