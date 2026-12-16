<?php

use App\Services\AiService;
use PHPUnit\Framework\TestCase;

class SeoHtmlCleanTest extends TestCase
{
    public function test_removes_meta_tags_and_document_elements(): void
    {
        $in = '<meta title="Isolierung | qpool24" /><meta description="Entdecken Sie …" />'
            . '<html><head><title>X</title><style>p{}</style></head><body>'
            . '<h2>Isolierung</h2><p>Text mit <strong>fett</strong>.</p><script>alert(1)</script></body></html>';

        $this->assertSame('<h2>Isolierung</h2><p>Text mit <strong>fett</strong>.</p>', AiService::cleanSeoHtml($in));
    }

    public function test_keeps_normal_description_untouched(): void
    {
        $in = '<h2>Badheizkörper</h2><p>Meta-Informationen im Text bleiben erhalten.</p><ul><li>A</li></ul>';
        $this->assertSame($in, AiService::cleanSeoHtml($in));
    }
}
