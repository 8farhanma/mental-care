<?php

namespace Tests\Unit;

use App\Libraries\ChatFormatter;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * MentalBot answers arrive as Markdown. The bubble must show clean text:
 * real paragraphs and lists, no raw Markdown symbols, and no HTML from the
 * model.
 *
 * @internal
 */
final class ChatFormatterTest extends CIUnitTestCase
{
    public function testParagraphsAndLineBreaks(): void
    {
        $html = ChatFormatter::toHtml("Halo, saya Julie.\nSaya siap membantu.\n\nApa yang Anda rasakan?");

        $this->assertSame('<p>Halo, saya Julie.<br>Saya siap membantu.</p><p>Apa yang Anda rasakan?</p>', $html);
    }

    public function testBulletListsInAnyMarkerStyle(): void
    {
        $html = ChatFormatter::toHtml("Tips:\n- Tidur cukup\n* Olahraga\n• Bicara dengan teman");

        $this->assertSame('<p>Tips:</p><ul><li>Tidur cukup</li><li>Olahraga</li><li>Bicara dengan teman</li></ul>', $html);
    }

    public function testItemsSeparatedByBlankLinesStayInOneList(): void
    {
        $html = ChatFormatter::toHtml("1. Tarik napas\n\n2. Tahan\n\n3. Hembuskan\n\nSemoga membantu.");

        $this->assertSame('<ol><li>Tarik napas</li><li>Tahan</li><li>Hembuskan</li></ol><p>Semoga membantu.</p>', $html);
    }

    public function testNumberedListKeepsItsStartNumber(): void
    {
        $html = ChatFormatter::toHtml("Lanjutan:\n4. Langkah empat\n5. Langkah lima");

        $this->assertStringContainsString('<ol start="4"><li>Langkah empat</li><li>Langkah lima</li></ol>', $html);
    }

    public function testBoldAndItalic(): void
    {
        $html = ChatFormatter::toHtml('Depresi adalah **gangguan suasana hati** yang *nyata* dan __bisa diobati__.');

        $this->assertSame('<p>Depresi adalah <strong>gangguan suasana hati</strong> yang <em>nyata</em> dan <strong>bisa diobati</strong>.</p>', $html);
    }

    public function testHeadingsBecomeBoldLinesWithoutHashes(): void
    {
        $html = ChatFormatter::toHtml("### Apa itu depresi?\nPenjelasan singkat.");

        $this->assertSame('<p><strong>Apa itu depresi?</strong></p><p>Penjelasan singkat.</p>', $html);
    }

    public function testTablesBecomeListItemsWithoutPipes(): void
    {
        $html = ChatFormatter::toHtml("| Gejala | Keterangan |\n|---|---|\n| Sedih | Lebih dari 2 minggu |\n| Lelah | Setiap hari |");

        $this->assertSame('<ul><li>Sedih – Lebih dari 2 minggu</li><li>Lelah – Setiap hari</li></ul>', $html);
    }

    public function testNoRawMarkdownSymbolsAreLeft(): void
    {
        $markdown = "## Judul\n---\n```\nkode\n```\nTeks dengan `kode` dan [tautan](https://example.com).\n"
            . "Bintang tanpa pasangan ** di sini * juga.\n> Kutipan";

        $text = strip_tags(ChatFormatter::toHtml($markdown));

        foreach (['#', '`', '**', ' * ', '[', '](', '---', '|', '>'] as $symbol) {
            $this->assertStringNotContainsString($symbol, $text, "symbol {$symbol} left in: {$text}");
        }
        $this->assertStringContainsString('tautan', $text);
        $this->assertStringContainsString('Kutipan', $text);
    }

    public function testMultiplicationAndAsterisksInsideWordsAreNotItalic(): void
    {
        $html = ChatFormatter::toHtml('Coba 4*4 detik, atau 2 * 3 kali.');

        $this->assertStringNotContainsString('<em>', $html);
        $this->assertStringContainsString('4*4', $html);
    }

    public function testModelHtmlIsEscaped(): void
    {
        $html = ChatFormatter::toHtml("<script>alert(1)</script>\n- **<img src=x onerror=alert(1)>**");

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('<strong>&lt;img src=x onerror=alert(1)&gt;</strong>', $html);
    }

    public function testOnlySymbolsGiveAnEmptyAnswer(): void
    {
        $this->assertSame('', ChatFormatter::toHtml("---\n\n```\n```\n|---|---|"));
    }
}
