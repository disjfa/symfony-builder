<?php

namespace App\Tests\Twig;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

final class MarkdownTest extends KernelTestCase
{
    public function testRendersMarkdownWithLineBreaks(): void
    {
        self::assertSame("<p><strong>Blue</strong><br>\nwall</p>\n", $this->render("**Blue**\nwall"));
        self::assertSame('', $this->render(null));
    }

    public function testEscapesHtmlAndRemovesUnsafeLinks(): void
    {
        $html = $this->render("<img src=x onerror=alert(1)>\n\n[a](javascript:alert(1)) ![b](data:text/html,x)\n\n<script>alert(1)</script>");

        self::assertStringNotContainsString('<script', $html);
        self::assertStringNotContainsString('<img src=x', $html);
        self::assertStringNotContainsString('javascript:', $html);
        self::assertStringNotContainsString('data:text', $html);
    }

    private function render(?string $text): string
    {
        return self::getContainer()->get(Environment::class)->createTemplate('{{ text|default("")|markdown_to_html }}')->render(['text' => $text]);
    }
}
