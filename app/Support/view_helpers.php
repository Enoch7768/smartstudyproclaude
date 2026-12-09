<?php

declare(strict_types=1);

use App\Support\Str;

function icon(string $name, string $class = ''): string
{
    static $paths = [
        'search' => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'cart' => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>',
        'bell' => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'check' => '<polyline points="20 6 9 17 4 12"/>',
        'arrow' => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
        'back' => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'book' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
        'video' => '<polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'lock' => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'pin' => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'sun' => '<circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>',
        'moon' => '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>',
        'menu' => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'x' => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'award' => '<circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>',
        'message' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'home' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'bookmark' => '<path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'package' => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>',
        'card' => '<rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
        'chart' => '<line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/>',
        'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>',
        'activity' => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
        'image' => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
        'flame' => '<path d="M12 2c1 4 5 5 5 10a5 5 0 0 1-10 0c0-2 1-3 2-4 0 2 1 3 2 3 0-3-1-6 1-9z"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
        'alert' => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'tool' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        'mic' => '<rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10v2a7 7 0 0 0 14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/>',
        'play' => '<circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/>',
        'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'mail' => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
        'chevron' => '<polyline points="9 18 15 12 9 6"/>',
        'arrow-up' => '<line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/>',
        'bag' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
        'user-circle' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="10" r="3"/><path d="M6.17 18.85A4 4 0 0 1 10 16h4a4 4 0 0 1 3.83 2.85"/>',
        'facebook' => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
        'instagram' => '<rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/>',
        'linkedin' => '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/>',
        'twitter-x' => '<path d="M4 4l11.733 16h4.267l-11.733-16z"/><path d="M4 20l6.768-6.768m2.46-2.46L20 4"/>',
    ];
    $inner = $paths[$name] ?? $paths['info'];
    return '<svg class="icon ' . e($class) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $inner . '</svg>';
}

function form_field(string $name, string $label, array $o = []): string
{
    $type = $o['type'] ?? 'text';
    $id = $o['id'] ?? 'f-' . preg_replace('/[^a-z0-9]+/i', '-', $name);
    $value = array_key_exists('value', $o) ? $o['value'] : '';
    $oldValue = old($name, null);
    if ($oldValue !== null) {
        $value = $oldValue;
    }
    $error = field_error($name);
    $describedBy = [];
    if (!empty($o['help'])) {
        $describedBy[] = $id . '-help';
    }
    if ($error) {
        $describedBy[] = $id . '-error';
    }
    $attrs = '';
    foreach (['required', 'autofocus', 'disabled', 'readonly'] as $flag) {
        if (!empty($o[$flag])) {
            $attrs .= ' ' . $flag;
        }
    }
    foreach (['autocomplete', 'min', 'max', 'step', 'maxlength', 'placeholder', 'inputmode', 'pattern', 'accept', 'rows'] as $a) {
        if (isset($o[$a])) {
            $attrs .= ' ' . $a . '="' . e($o[$a]) . '"';
        }
    }
    foreach ($o['attrs'] ?? [] as $k => $v) {
        $attrs .= ' ' . e($k) . '="' . e($v) . '"';
    }
    if ($describedBy) {
        $attrs .= ' aria-describedby="' . implode(' ', $describedBy) . '"';
    }
    if ($error) {
        $attrs .= ' aria-invalid="true"';
    }
    $req = !empty($o['required']) ? ' <span class="req" aria-hidden="true">*</span>' : '';
    $html = '<div class="field' . ($error ? ' has-error' : '') . ($type === 'checkbox' ? ' check' : '') . '">';
    if ($type === 'checkbox') {
        $checked = ($value === '1' || $value === 1 || $value === true || $value === 'on') ? ' checked' : '';
        $html .= '<input type="hidden" name="' . e($name) . '" value="0"><label for="' . e($id) . '"><input type="checkbox" id="' . e($id) . '" name="' . e($name) . '" value="1"' . $checked . $attrs . '> <span>' . (!empty($o['html']) ? $label : e($label)) . '</span></label>';
    } else {
        $html .= '<label for="' . e($id) . '">' . e($label) . $req . '</label>';
        if ($type === 'textarea') {
            $html .= '<textarea id="' . e($id) . '" name="' . e($name) . '"' . $attrs . '>' . e($value) . '</textarea>';
        } elseif ($type === 'select') {
            $html .= '<select id="' . e($id) . '" name="' . e($name) . '"' . $attrs . '>';
            foreach ($o['options'] ?? [] as $v => $text) {
                $html .= '<option value="' . e($v) . '"' . ((string) $v === (string) $value ? ' selected' : '') . '>' . e($text) . '</option>';
            }
            $html .= '</select>';
        } elseif ($type === 'password') {
            $html .= '<div class="password-wrap"><input type="password" id="' . e($id) . '" name="' . e($name) . '"' . $attrs . '><button type="button" class="btn btn-ghost btn-sm toggle-pass" data-toggle-password="' . e($id) . '" aria-label="Show password">Show</button></div>';
        } elseif ($type === 'file') {
            $html .= '<input type="file" id="' . e($id) . '" name="' . e($name) . '"' . $attrs . '>';
        } else {
            $html .= '<input type="' . e($type) . '" id="' . e($id) . '" name="' . e($name) . '" value="' . e($value) . '"' . $attrs . '>';
        }
    }
    if (!empty($o['help'])) {
        $html .= '<p class="help" id="' . e($id) . '-help">' . e($o['help']) . '</p>';
    }
    if ($error) {
        $html .= '<p class="error" id="' . e($id) . '-error" role="alert">' . e($error) . '</p>';
    }
    return $html . '</div>';
}

function status_badge(string $status): string
{
    $map = [
        'published' => ['success', 'Published'], 'draft' => ['neutral', 'Draft'], 'archived' => ['neutral', 'Archived'],
        'active' => ['success', 'Active'], 'completed' => ['success', 'Completed'], 'submitted' => ['info', 'Submitted'], 'needs_information' => ['warning', 'Needs information'], 'quoted' => ['info', 'Quote sent'], 'ready_for_review' => ['info', 'Ready for review'], 'closed' => ['neutral', 'Closed'], 'suspended' => ['danger', 'Suspended'], 'expired' => ['warning', 'Expired'], 'cancelled' => ['neutral', 'Cancelled'],
        'pending' => ['warning', 'Pending'], 'awaiting_payment' => ['warning', 'Awaiting payment'], 'paid' => ['success', 'Paid'], 'processing' => ['info', 'Preparing'], 'fulfilled' => ['success', 'Fulfilled'],
        'failed' => ['danger', 'Failed'], 'refunded' => ['neutral', 'Refunded'], 'partially_refunded' => ['neutral', 'Partly refunded'],
        'initiated' => ['neutral', 'Started'], 'successful' => ['success', 'Successful'], 'sent' => ['info', 'Sent'], 'accepted' => ['success', 'Accepted'], 'declined' => ['neutral', 'Declined'],
        'dispatched' => ['info', 'Dispatched'], 'delivered' => ['success', 'Delivered'], 'not_applicable' => ['neutral', 'Not applicable'],
        'approved' => ['info', 'Approved'], 'rejected' => ['danger', 'Rejected'],
        'scheduled' => ['info', 'Scheduled'], 'live' => ['success', 'Live now'],
        'registered' => ['info', 'Registered'], 'attended' => ['success', 'Attended'], 'absent' => ['warning', 'Absent'],
        'in_progress' => ['info', 'In progress'], 'graded' => ['success', 'Graded'], 'deactivated' => ['neutral', 'Deactivated'], 'pending_verification' => ['warning', 'Unverified'],
        'error' => ['danger', 'Error'], 'warning' => ['warning', 'Warning'], 'info' => ['info', 'Info'],
    ];
    [$tone, $label] = $map[$status] ?? ['neutral', ucfirst(str_replace('_', ' ', $status))];
    return '<span class="badge badge-' . $tone . '">' . e($label) . '</span>';
}

function cover_html(?string $publicId, string|int $seed, string $title, string $alt = ''): string
{
    if ($publicId) {
        return '<div class="cover"><img src="/media/' . e($publicId) . '" alt="' . e($alt) . '" loading="lazy" decoding="async"></div>';
    }
    return '<div class="cover cover-art" style="--h:' . Str::hue($seed) . '" aria-hidden="true"><span>' . e($title) . '</span></div>';
}

function pagination_html(int $page, int $pages, array $query = [], string $path = ''): string
{
    if ($pages <= 1) {
        return '';
    }
    $link = function (int $p, string $label, string $extra = '') use ($query, $path): string {
        $q = http_build_query(array_filter(array_merge($query, ['page' => $p]), fn ($v) => $v !== '' && $v !== null));
        return '<a href="' . e($path . '?' . $q) . '"' . $extra . '>' . $label . '</a>';
    };
    $html = '<nav class="pagination" aria-label="Pagination">';
    $html .= $page > 1 ? $link($page - 1, 'Previous') : '<span class="disabled" aria-disabled="true">Previous</span>';
    $start = max(1, $page - 2);
    $end = min($pages, $page + 2);
    if ($start > 1) {
        $html .= $link(1, '1') . ($start > 2 ? '<span class="disabled">…</span>' : '');
    }
    for ($i = $start; $i <= $end; $i++) {
        $html .= $i === $page ? '<span class="current" aria-current="page">' . $i . '</span>' : $link($i, (string) $i);
    }
    if ($end < $pages) {
        $html .= ($end < $pages - 1 ? '<span class="disabled">…</span>' : '') . $link($pages, (string) $pages);
    }
    $html .= $page < $pages ? $link($page + 1, 'Next') : '<span class="disabled" aria-disabled="true">Next</span>';
    return $html . '</nav>';
}

function progress_bar(int $percent, string $label = 'Progress', bool $thick = false): string
{
    $percent = max(0, min(100, $percent));
    return '<div class="progress' . ($thick ? ' thick' : '') . '" role="progressbar" aria-label="' . e($label) . '" aria-valuenow="' . $percent . '" aria-valuemin="0" aria-valuemax="100"><span style="width:' . $percent . '%"></span></div>';
}

function price_html(array $course): string
{
    $currency = $course['currency'] ?? config('app.currency');
    $effective = (int) ($course['effective_minor'] ?? 0);
    if ($effective === 0) {
        return '<span class="price price-free">Free</span>';
    }
    $regular = (int) ($course['price_minor'] ?? 0);
    $struck = $regular > $effective ? '<s>' . e(money($regular, $currency)) . '</s>' : '';
    return '<span class="price">' . $struck . e(money($effective, $currency)) . '</span>';
}

function delivery_label(string $type): string
{
    return \App\Services\CourseService::DELIVERY[$type] ?? $type;
}

function safe_next(?string $path): string
{
    return is_string($path) && preg_match('#^/(?!/)[A-Za-z0-9\-._~/?=&%]*$#', $path) ? $path : '/dashboard';
}
