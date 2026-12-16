<?php

namespace OpenSuiteMod\FilamentGuidance\Tests;

use OpenSuiteMod\FilamentGuidance\Support\DocumentationGuide;

final class DocumentationSafetyTest extends TestCase
{
    public function test_rendered_guides_strip_raw_html_and_unsafe_links_but_keep_safe_content(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'guidance-markdown-');
        self::assertNotFalse($path);
        try {
            file_put_contents($path, "# Safety\n\n<script>alert('unsafe')</script>\n\n[Unsafe](javascript:alert(1))\n\n[Safe](https://example.test/help)");
            $guide = new DocumentationGuide('safety', 'Safety', 'Help', '', [], [], [], null, '', [], $path);

            $html = $guide->html();

            self::assertStringContainsString('<h1>Safety</h1>', $html);
            self::assertStringContainsString('href="https://example.test/help"', $html);
            self::assertStringNotContainsString('<script', $html);
            self::assertStringNotContainsString('javascript:', $html);
        } finally {
            unlink($path);
        }
    }
}
