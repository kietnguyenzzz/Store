<?php
declare(strict_types=1);

namespace App\Services;

final class ArticleRenderer
{
    /**
     * Converts safe Markdown-like rich product articles into XSS-safe HTML + Table of Contents.
     *
     * @return array{html:string,toc:array<int,array{level:int,id:string,title:string}>}
     */
    public static function render(?string $source): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim((string) ($source ?? '')));
        if ($text === '') {
            return ['html' => '', 'toc' => []];
        }

        $lines = explode("\n", $text);
        $count = count($lines);
        $html = [];
        $toc = [];
        $usedIds = [];
        $i = 0;

        while ($i < $count) {
            $line = $lines[$i];
            $trimmed = trim($line);

            if ($trimmed === '') {
                $i++;
                continue;
            }

            // Fenced code block ```
            if (str_starts_with($trimmed, '```')) {
                $codeLines = [];
                $i++;
                while ($i < $count && !str_starts_with(trim($lines[$i]), '```')) {
                    $codeLines[] = $lines[$i];
                    $i++;
                }
                $i++; // skip closing fence
                $html[] = '<pre><code>' . e(implode("\n", $codeLines)) . '</code></pre>';
                continue;
            }

            // Headings (## and ###)
            if (preg_match('/^(#{2,3})\s+(.+)$/', $trimmed, $m)) {
                $level = strlen($m[1]);
                $title = trim($m[2]);
                $baseId = 'sec-' . slugify($title);
                $id = $baseId;
                $n = 2;
                while (isset($usedIds[$id])) {
                    $id = $baseId . '-' . $n++;
                }
                $usedIds[$id] = true;
                $toc[] = ['level' => $level, 'id' => $id, 'title' => $title];
                $html[] = sprintf('<h%d id="%s">%s</h%d>', $level, e($id), self::inline($title), $level);
                $i++;
                continue;
            }

            // Standalone YouTube embed: [youtube](https://...)
            if (preg_match('/^\[youtube\]\((https?:\/\/[^\s)]+)\)$/i', $trimmed, $m)) {
                $embedUrl = self::extractYoutubeEmbed($m[1]);
                if ($embedUrl !== null) {
                    $html[] = '<div class="video-embed"><iframe src="' . e($embedUrl) . '" title="Video Demo" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe></div>';
                }
                $i++;
                continue;
            }

            // Standalone Image: ![caption](url)
            if (preg_match('/^!\[([^\]]*)\]\(([^)\s]+)\)$/', $trimmed, $m)) {
                $alt = trim($m[1]);
                $url = self::safeUrl($m[2]);
                if ($url !== null) {
                    $cap = $alt !== '' ? '<figcaption>' . e($alt) . '</figcaption>' : '';
                    $html[] = '<figure><img src="' . e($url) . '" alt="' . e($alt !== '' ? $alt : 'Minh họa sản phẩm') . '" data-lightbox="' . e($url) . '" loading="lazy">' . $cap . '</figure>';
                }
                $i++;
                continue;
            }

            // Blockquote (> ...)
            if (str_starts_with($trimmed, '>')) {
                $quoteLines = [];
                while ($i < $count && str_starts_with(trim($lines[$i]), '>')) {
                    $quoteLines[] = ltrim(substr(trim($lines[$i]), 1));
                    $i++;
                }
                $html[] = '<blockquote>' . self::inline(implode('<br>', $quoteLines), allowBr: true) . '</blockquote>';
                continue;
            }

            // Markdown Table (| col | col |)
            if (str_starts_with($trimmed, '|') && ($i + 1) < $count && preg_match('/^\|?[\s:\-\|]+\|?$/', trim($lines[$i + 1]))) {
                $headers = self::parseTableRow($trimmed);
                $i += 2; // skip header + separator
                $rows = [];
                while ($i < $count && str_starts_with(trim($lines[$i]), '|')) {
                    $rows[] = self::parseTableRow(trim($lines[$i]));
                    $i++;
                }
                $thead = '<thead><tr>' . implode('', array_map(static fn(string $c): string => '<th>' . self::inline($c) . '</th>', $headers)) . '</tr></thead>';
                $tbodyRows = [];
                foreach ($rows as $row) {
                    $cells = array_map(static fn(string $c): string => '<td>' . self::inline($c) . '</td>', $row);
                    $tbodyRows[] = '<tr>' . implode('', $cells) . '</tr>';
                }
                $html[] = '<div class="article-table-wrap"><table>' . $thead . '<tbody>' . implode('', $tbodyRows) . '</tbody></table></div>';
                continue;
            }

            // Unordered list (- or *)
            if (preg_match('/^[-*]\s+(.+)$/', $trimmed)) {
                $items = [];
                while ($i < $count && preg_match('/^[-*]\s+(.+)$/', trim($lines[$i]), $m)) {
                    $items[] = '<li>' . self::inline(trim($m[1])) . '</li>';
                    $i++;
                }
                $html[] = '<ul>' . implode('', $items) . '</ul>';
                continue;
            }

            // Ordered list (1. ...)
            if (preg_match('/^\d+\.\s+(.+)$/', $trimmed)) {
                $items = [];
                while ($i < $count && preg_match('/^\d+\.\s+(.+)$/', trim($lines[$i]), $m)) {
                    $items[] = '<li>' . self::inline(trim($m[1])) . '</li>';
                    $i++;
                }
                $html[] = '<ol>' . implode('', $items) . '</ol>';
                continue;
            }

            // Paragraph (collect consecutive plain lines)
            $para = [];
            while ($i < $count) {
                $cur = trim($lines[$i]);
                if (
                    $cur === ''
                    || str_starts_with($cur, '```')
                    || str_starts_with($cur, '>')
                    || str_starts_with($cur, '|')
                    || preg_match('/^(#{2,3})\s+/', $cur)
                    || preg_match('/^[-*]\s+/', $cur)
                    || preg_match('/^\d+\.\s+/', $cur)
                    || preg_match('/^!\[[^\]]*\]\([^)\s]+\)$/', $cur)
                    || preg_match('/^\[youtube\]\(/i', $cur)
                ) {
                    break;
                }
                $para[] = self::inline($cur);
                $i++;
            }
            if ($para !== []) {
                $html[] = '<p>' . implode('<br>', $para) . '</p>';
            }
        }

        return [
            'html' => implode("\n", $html),
            'toc' => $toc,
        ];
    }

    private static function inline(string $text, bool $allowBr = false): string
    {
        if ($allowBr) {
            $parts = explode('<br>', $text);
            return implode('<br>', array_map(static fn(string $p): string => self::inline($p, false), $parts));
        }

        $safe = e($text);

        // Inline code `code`
        $safe = preg_replace('/`([^`]+)`/', '<code>$1</code>', $safe) ?? $safe;

        // Bold **text**
        $safe = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $safe) ?? $safe;

        // Italic *text*
        $safe = preg_replace('/(?<!\*)\*([^*]+)\*(?!\*)/', '<em>$1</em>', $safe) ?? $safe;

        // Safe links [label](url)
        $safe = preg_replace_callback(
            '/\[([^\]]+)\]\(([^)\s]+)\)/',
            static function (array $m): string {
                $rawUrl = html_entity_decode($m[2], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $url = self::safeUrl($rawUrl);
                if ($url === null) {
                    return $m[1];
                }
                $ext = str_starts_with($url, 'http') ? ' target="_blank" rel="noopener"' : '';
                return '<a href="' . e($url) . '"' . $ext . '>' . $m[1] . '</a>';
            },
            $safe
        ) ?? $safe;

        return $safe;
    }

    private static function parseTableRow(string $line): array
    {
        $trimmed = trim($line, " \t|");
        return array_map('trim', explode('|', $trimmed));
    }

    private static function safeUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (in_array($scheme, ['http', 'https'], true)) {
            return $url;
        }
        return null;
    }

    private static function extractYoutubeEmbed(string $url): ?string
    {
        if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/' . $m[1];
        }
        return null;
    }
}
