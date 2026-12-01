<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\AnalyticsService;
use App\Support\Money;

final class ReportController extends Controller
{
    public function index(Request $r): Response
    {
        [$from, $to, $courseId] = $this->range($r);
        $data = (new AnalyticsService())->report($from, $to, $courseId);
        if ($export = (string) $r->query('export', '')) {
            return $this->csv($export, $data, $from, $to);
        }
        page_title('Reports');
        return $this->view('admin/reports', ['from' => $from, 'to' => $to, 'courseId' => $courseId, 'courses' => db()->all('SELECT id, title FROM courses ORDER BY title'), 'd' => $data], 'admin');
    }

    private function range(Request $r): array
    {
        $valid = fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
        $to = $valid($r->query('to')) ? (string) $r->query('to') : gmdate('Y-m-d');
        $from = $valid($r->query('from')) ? (string) $r->query('from') : gmdate('Y-m-d', strtotime('-30 days'));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        return [$from, $to, $r->query('course') ? (int) $r->query('course') : null];
    }

    private function csv(string $kind, array $data, string $from, string $to): Response
    {
        $map = ['sales' => 'sales', 'enrollments' => 'enrollments', 'payments' => 'payment_summary', 'assessments' => 'assessments'];
        if (!isset($map[$kind])) {
            $this->notFound();
        }
        $rows = $data[$map[$kind]];
        $out = fopen('php://temp', 'r+');
        if ($rows) {
            fputcsv($out, array_keys($rows[0]));
            foreach ($rows as $row) {
                if (isset($row['revenue'], $row['currency'])) {
                    $row['revenue'] = Money::toDecimal((int) $row['revenue'], $row['currency']);
                }
                if (isset($row['total'], $row['currency'])) {
                    $row['total'] = Money::toDecimal((int) $row['total'], $row['currency']);
                }
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $row));
            }
        } else {
            fputcsv($out, ['No data for this period']);
        }
        rewind($out);
        $body = (string) stream_get_contents($out);
        return (new Response($body, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="' . $kind . '-' . $from . '-to-' . $to . '.csv"']));
    }
}
