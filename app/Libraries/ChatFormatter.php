<?php

namespace App\Libraries;

/**
 * Turns the Markdown a chat model writes into the small HTML subset the
 * MentalBot bubble shows: <p>, <ul>/<ol>/<li>, <strong>, <em> and <br>.
 *
 * Headings become bold lines, tables become list items, and code fences,
 * horizontal rules, backticks and link syntax are dropped, so no raw
 * Markdown symbols reach the user. All model text is escaped before any
 * tag is added.
 */
final class ChatFormatter
{
    /** @var list<string> */
    private array $html = [];

    /** @var list<string> */
    private array $paragraph = [];

    /** 'ul', 'ol' or null when no list is open */
    private ?string $listType = null;

    private int $listStart = 1;

    /** @var list<string> */
    private array $items = [];

    public static function toHtml(string $markdown): string
    {
        return (new self())->format($markdown);
    }

    private function format(string $markdown): string
    {
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $markdown));
        $count = count($lines);

        for ($i = 0; $i < $count; $i++) {
            $raw  = $lines[$i];
            $line = trim($raw);

            // Blank line: end of a paragraph. A list stays open, so items the
            // model separates with blank lines still form one list; any other
            // content closes it.
            if ($line === '') {
                $this->flushParagraph();

                continue;
            }

            // Code fences and horizontal rules carry no text of their own
            if (str_starts_with($line, '```') || str_starts_with($line, '~~~')
                || preg_match('/^([-*_])(\s*\1){2,}$/', $line)) {
                $this->flush();

                continue;
            }

            // Tables: drop the separator and the header row, keep each data row as a list item
            if ($this->isTableSeparator($line)) {
                continue;
            }
            if ($this->isTableRow($line)) {
                if ($i + 1 < $count && $this->isTableSeparator(trim($lines[$i + 1]))) {
                    continue; // header row
                }
                $cells = array_values(array_filter(
                    array_map('trim', explode('|', trim($line, '|'))),
                    static fn (string $cell): bool => $cell !== '',
                ));
                if ($cells !== []) {
                    $this->addItem('ul', 1, implode(' – ', array_map([$this, 'inline'], $cells)));
                }

                continue;
            }

            // Headings become a bold line of their own
            if (preg_match('/^#{1,6}\s+(.*?)\s*#*$/', $line, $m)) {
                $this->flush();
                $text = $this->inline($m[1]);
                if ($text !== '') {
                    $this->html[] = '<p><strong>' . $text . '</strong></p>';
                }

                continue;
            }

            // Bullet and numbered list items (nested ones are flattened)
            if (preg_match('/^[-*+•]\s+(.*)$/u', $line, $m)) {
                $this->addItem('ul', 1, $this->inline($m[1]));

                continue;
            }
            if (preg_match('/^(\d{1,3})[.)]\s+(.*)$/', $line, $m)) {
                $this->addItem('ol', (int) $m[1], $this->inline($m[2]));

                continue;
            }

            // Quotes are shown as ordinary text
            if (preg_match('/^>\s?(.*)$/', $line, $m)) {
                $line = trim($m[1]);
                if ($line === '') {
                    continue;
                }
            }

            // An indented line right after a list item continues that item
            if ($this->listType !== null && $this->items !== [] && preg_match('/^\s+/', $raw)) {
                $this->items[count($this->items) - 1] .= ' ' . $this->inline($line);

                continue;
            }

            $this->flushList();
            $this->paragraph[] = $this->inline($line);
        }

        $this->flush();

        return implode('', $this->html);
    }

    /**
     * Escape one line of model text, then apply bold and italics.
     */
    private function inline(string $text): string
    {
        $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // Links and images: keep only the visible text
        $text = preg_replace('/!?\[([^\]]*)\]\([^)]*\)/', '$1', $text);
        // Inline code: keep the text, drop the backticks
        $text = preg_replace('/`+([^`]*)`+/', '$1', $text);
        $text = str_replace('`', '', $text);

        $text = preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/u', '<strong>$1</strong>', $text);
        $text = preg_replace('/__(?=\S)(.+?)(?<=\S)__/u', '<strong>$1</strong>', $text);
        $text = preg_replace('/(?<![\w*])\*(?=\S)([^*]+?)(?<=\S)\*(?![\w*])/u', '<em>$1</em>', $text);

        // Whatever markers are left had no partner: drop them
        $text = str_replace(['**', '__'], '', $text);
        $text = preg_replace('/(^|\s)\*(?=\s|$)/u', '$1', $text);

        return trim($text);
    }

    private function addItem(string $type, int $number, string $text): void
    {
        $this->flushParagraph();
        if ($this->listType !== $type) {
            $this->flushList();
            $this->listType  = $type;
            $this->listStart = $number;
        }
        if ($text !== '') {
            $this->items[] = $text;
        }
    }

    private function flush(): void
    {
        $this->flushParagraph();
        $this->flushList();
    }

    private function flushParagraph(): void
    {
        $lines = array_values(array_filter($this->paragraph, static fn (string $l): bool => $l !== ''));
        if ($lines !== []) {
            $this->html[] = '<p>' . implode('<br>', $lines) . '</p>';
        }
        $this->paragraph = [];
    }

    private function flushList(): void
    {
        if ($this->listType !== null && $this->items !== []) {
            $start = $this->listType === 'ol' && $this->listStart > 1 ? ' start="' . $this->listStart . '"' : '';
            $this->html[] = '<' . $this->listType . $start . '><li>'
                . implode('</li><li>', $this->items)
                . '</li></' . $this->listType . '>';
        }
        $this->listType = null;
        $this->items    = [];
    }

    private function isTableRow(string $line): bool
    {
        return strlen($line) > 1 && $line[0] === '|' && str_ends_with($line, '|');
    }

    private function isTableSeparator(string $line): bool
    {
        return (bool) preg_match('/^\|?\s*:?-{3,}:?\s*(\|\s*:?-{3,}:?\s*)*\|?$/', $line);
    }
}
