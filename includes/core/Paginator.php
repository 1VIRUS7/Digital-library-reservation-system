<?php
/**
 * Paginator - works out LIMIT/OFFSET and prints Bootstrap page links
 * that keep the current search filters in the URL.
 */
class Paginator
{
    public int $total;
    public int $perPage;
    public int $page;
    public int $pages;

    public function __construct(int $total, int $perPage, int $page)
    {
        $this->total   = max(0, $total);
        $this->perPage = max(1, $perPage);
        $this->pages   = max(1, (int) ceil($this->total / $this->perPage));
        $this->page    = min(max(1, $page), $this->pages);
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    /** "Showing 9-16 of 40" */
    public function summary(): string
    {
        if ($this->total === 0) {
            return 'No results';
        }
        $from = $this->offset() + 1;
        $to   = min($this->total, $this->offset() + $this->perPage);
        return "Showing {$from}-{$to} of {$this->total}";
    }

    public function render(): string
    {
        if ($this->pages <= 1) {
            return '';
        }
        $html = '<nav aria-label="Pages"><ul class="pagination justify-content-center mb-0">';
        $html .= $this->link($this->page - 1, '&laquo;', $this->page <= 1, false, 'Previous page');
        for ($i = 1; $i <= $this->pages; $i++) {
            // Show the first, the last and the pages around the current one.
            if ($i === 1 || $i === $this->pages || abs($i - $this->page) <= 2) {
                $html .= $this->link($i, (string) $i, false, $i === $this->page);
            } elseif (abs($i - $this->page) === 3) {
                $html .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
            }
        }
        $html .= $this->link($this->page + 1, '&raquo;', $this->page >= $this->pages, false, 'Next page');
        return $html . '</ul></nav>';
    }

    private function link(int $page, string $label, bool $disabled, bool $active, string $aria = ''): string
    {
        $class = 'page-item' . ($disabled ? ' disabled' : '') . ($active ? ' active' : '');
        $query = $_GET;
        $query['page'] = $page;
        $href  = '?' . http_build_query($query);
        $ariaAttr = $aria !== '' ? ' aria-label="' . $aria . '"' : '';
        return '<li class="' . $class . '"><a class="page-link" href="' . e($href) . '"' . $ariaAttr . '>' . $label . '</a></li>';
    }
}
