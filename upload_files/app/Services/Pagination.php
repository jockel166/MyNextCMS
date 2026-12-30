<?php
declare(strict_types=1);

namespace MyNextCMS\Services;

use MyNextCMS\Core\Security;

/**
 * Saubere Seitennummerierung (Pagination) für Frontend- & ACP-Listen.
 */
final class Pagination
{
    public readonly int $currentPage;
    public readonly int $totalPages;
    public readonly int $offset;

    public function __construct(
        public readonly int $totalItems,
        public readonly int $perPage = 12,
        int $currentPage = 1
    ) {
        $safePerPage = max(1, $perPage);
        $this->totalPages = max(1, (int)ceil(max(0, $totalItems) / $safePerPage));
        $this->currentPage = max(1, min($this->totalPages, $currentPage));
        $this->offset = ($this->currentPage - 1) * $safePerPage;
    }

    /**
     * Rendert eine zugängliche HTML-Seitenleiste.
     */
    public function render(string $baseUrl): string
    {
        if ($this->totalPages <= 1) {
            return '';
        }

        $sep = str_contains($baseUrl, '?') ? '&' : '?';
        $html = '<nav class="mnc-pagination" aria-label="Seitennavigation">';

        if ($this->currentPage > 1) {
            $prevUrl = Security::escape($baseUrl . $sep . 'page=' . ($this->currentPage - 1));
            $html .= '<a class="mnc-btn mnc-btn-sm" href="' . $prevUrl . '">&laquo; Zurück</a>';
        }

        $start = max(1, $this->currentPage - 2);
        $end = min($this->totalPages, $this->currentPage + 2);

        for ($p = $start; $p <= $end; $p++) {
            $url = Security::escape($baseUrl . $sep . 'page=' . $p);
            $cls = $p === $this->currentPage ? 'mnc-btn mnc-btn-sm mnc-btn-primary' : 'mnc-btn mnc-btn-sm';
            $aria = $p === $this->currentPage ? ' aria-current="page"' : '';
            $html .= '<a class="' . $cls . '" href="' . $url . '"' . $aria . '>' . $p . '</a>';
        }

        if ($this->currentPage < $this->totalPages) {
            $nextUrl = Security::escape($baseUrl . $sep . 'page=' . ($this->currentPage + 1));
            $html .= '<a class="mnc-btn mnc-btn-sm" href="' . $nextUrl . '">Weiter &raquo;</a>';
        }

        return $html . '</nav>';
    }

    /**
     * Rendert die kompakte 1:1-Portal-Seitenleiste:
     * „Seiten (190): (< zurück) (1) 2 3 4 5 6 7 8 9 10 weiter >“
     */
    public function renderClassic(string $baseUrl, int $window = 10): string
    {
        if ($this->totalPages <= 1) {
            return '';
        }

        $sep = str_contains($baseUrl, '?') ? '&' : '?';
        $win = max(5, min(20, $window));
        $half = (int)floor($win / 2);

        $start = max(1, $this->currentPage - $half + 1);
        $end = min($this->totalPages, $start + $win - 1);
        if ($end - $start + 1 < $win) {
            $start = max(1, $end - $win + 1);
        }

        $parts = ['<strong>Seiten</strong> (' . $this->totalPages . '):'];

        if ($this->currentPage > 1) {
            $prevHref = $this->currentPage === 2
                ? $baseUrl
                : ($baseUrl . $sep . 'page=' . ($this->currentPage - 1));
            $parts[] = '<a href="' . Security::escape($prevHref) . '">&lt; zurück</a>';
        }

        for ($p = $start; $p <= $end; $p++) {
            if ($p === $this->currentPage) {
                $parts[] = '<span class="mnc-page-cur-wrap">(<span class="mnc-page-cur">' . $p . '</span>)</span>';
            } else {
                $href = $p === 1 ? $baseUrl : ($baseUrl . $sep . 'page=' . $p);
                $parts[] = '<a href="' . Security::escape($href) . '">' . $p . '</a>';
            }
        }

        if ($this->currentPage < $this->totalPages) {
            $nextHref = $baseUrl . $sep . 'page=' . ($this->currentPage + 1);
            $parts[] = '<a href="' . Security::escape($nextHref) . '">weiter &gt;</a>';
        }

        return '<nav class="mnc-classic-pages" aria-label="Seitennavigation">' . implode(' ', $parts) . '</nav>';
    }
}
