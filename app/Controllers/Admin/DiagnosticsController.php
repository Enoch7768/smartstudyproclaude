<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Migrator;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\NotificationOutboxService;
use Throwable;

final class DiagnosticsController extends Controller
{
    public function index(Request $r): Response
    {
        $ref = trim((string) $r->query('ref', ''));
        $level = (string) $r->query('level', '');
        $where = [];
        $params = [];
        if ($ref !== '') {
            $where[] = 'support_reference = ?';
            $params[] = strtoupper($ref);
        }
        if (in_array($level, ['error', 'warning'], true)) {
            $where[] = 'level = ?';
            $params[] = $level;
        }
        $backupSets = glob(config('storage.path') . '/backups/smartstudypro-*', GLOB_ONLYDIR) ?: [];
        rsort($backupSets, SORT_STRING);
        $latestBackup = $backupSets ? basename($backupSets[0]) : 'No completed backup set';
        $logs = db()->all('SELECT * FROM system_logs' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC LIMIT 60', $params);
        foreach ($logs as &$l) {
            $l['ctx'] = json_decode((string) $l['context_json'], true) ?: [];
        }
        page_title('Diagnostics');
        \App\Core\View::set('noindex', true);
        return $this->view('admin/diagnostics', [
            'checks' => $this->checks(), 'logs' => $logs, 'ref' => $ref, 'level' => $level,
            'requestSummaries' => db()->all('SELECT request_id, method, route, response_status, duration_ms, content_type, created_at FROM request_summaries ORDER BY id DESC LIMIT 50'),
            'failedPayments' => db()->all("SELECT p.public_id, p.provider, p.status, p.failure_reason, p.created_at, o.order_number FROM payments p JOIN orders o ON o.id = p.order_id WHERE p.status IN ('failed','pending') ORDER BY p.id DESC LIMIT 10"),
            'outboxCounts' => [
                'pending' => (int) db()->value("SELECT COUNT(*) FROM notification_outbox WHERE status IN ('pending','retry')"),
                'processing' => (int) db()->value("SELECT COUNT(*) FROM notification_outbox WHERE status = 'processing'"),
                'failed' => (int) db()->value("SELECT COUNT(*) FROM notification_outbox WHERE status = 'failed'"),
            ],
            'stalePaymentCount' => (int) db()->value("SELECT COUNT(*) FROM payments WHERE status = 'pending' AND provider IN ('paypal','dpo') AND created_at <= datetime('now','-5 minutes')"),
            'reconciliationErrors' => (int) db()->value("SELECT COUNT(*) FROM payment_reconciliation_locks WHERE last_error IS NOT NULL"),
            'latestBackup' => $latestBackup,
            'failedOutbox' => db()->all("SELECT id, subject, attempts, created_at FROM notification_outbox WHERE status = 'failed' ORDER BY id DESC LIMIT 10"),
            'aiErrors' => (int) db()->value("SELECT COUNT(*) FROM ai_usage WHERE status = 'error' AND created_at >= datetime('now','-1 day')"),
            'env' => ['PHP' => PHP_VERSION, 'Environment' => config('app.env'), 'Debug' => config('app.debug') ? 'on' : 'off', 'Timezone' => config('app.timezone'), 'Mail driver' => config('app.mail.driver'), 'Server' => PHP_SAPI],
        ], 'admin');
    }


    public function retryOutbox(Request $r, string $id): Response
    {
        if (!ctype_digit($id)) {
            $this->notFound();
        }
        $ok = db()->transaction(function () use ($id): bool {
            $retried = (new NotificationOutboxService())->retryFailed((int) $id);
            if ($retried) {
                AuditService::admin('notification_outbox.retry', 'notification_outbox', (int) $id);
            }
            return $retried;
        });
        flash($ok ? 'success' : 'error', $ok ? 'Email queued for another delivery attempt.' : 'That email is no longer in a retryable failed state.');
        return $this->redirect('/admin/diagnostics');
    }

    public function export(Request $r): Response
    {
        $logs = db()->all('SELECT level, category, message, support_reference, created_at FROM system_logs ORDER BY id DESC LIMIT 100');
        foreach ($logs as &$log) {
            $log['message'] = \App\Core\Logger::redactString((string) $log['message']);
        }
        unset($log);
        $requests = db()->all('SELECT request_id, method, route, response_status, duration_ms, content_type, created_at FROM request_summaries ORDER BY id DESC LIMIT 100');
        $response = Response::json([
            'generated_at' => gmdate('Y-m-d H:i:s'),
            'logs' => $logs,
            'request_summaries' => $requests,
        ]);
        $response->header('Content-Disposition', 'attachment; filename="smartstudypro-diagnostics-' . gmdate('Ymd-His') . '.json"');
        $response->header('Cache-Control', 'private, no-store');
        return $response;
    }

    private function checks(): array
    {
        $checks = [];
        $add = function (string $name, bool $ok, string $detail) use (&$checks) {
            $checks[] = ['name' => $name, 'ok' => $ok, 'detail' => $detail];
        };
        try {
            $one = db()->value('SELECT 1');
            $integrity = (string) db()->value('PRAGMA integrity_check');
            $add('Database reachable', $one == 1, 'SQLite responded');
            $add('Database integrity', $integrity === 'ok', $integrity);
            $fk = db()->all('PRAGMA foreign_key_check');
            $add('Foreign keys consistent', count($fk) === 0, count($fk) === 0 ? 'No violations' : count($fk) . ' violation(s)');
        } catch (Throwable $e) {
            $add('Database reachable', false, $e->getMessage());
        }
        try {
            $pending = (new Migrator(db(), BASE_PATH . '/database/migrations'))->pending();
            $add('Migrations up to date', $pending === [], $pending ? count($pending) . ' pending' : 'All applied');
        } catch (Throwable $e) {
            $add('Migrations up to date', false, $e->getMessage());
        }
        $publishedDir = BASE_PATH . '/public/assets/published-pages';
        $publishedParent = dirname($publishedDir);
        $publishedWritable = is_dir($publishedDir) ? is_writable($publishedDir) : (is_dir($publishedParent) && is_writable($publishedParent));
        $add('Published page CSS output', $publishedWritable, $publishedWritable ? 'Writable' : 'Not writable; publishing pages may fail');
        foreach (['logs', 'sessions', 'uploads', 'backups', 'mail', 'published-pages'] as $d) {
            $p = config('storage.path') . '/' . $d;
            $add('Storage: ' . $d, is_dir($p) && is_writable($p), is_writable($p) ? 'Writable' : 'Not writable');
        }
        foreach (['pdo_sqlite', 'mbstring', 'fileinfo', 'openssl', 'sodium'] as $ext) {
            $add('Required PHP extension: ' . $ext, extension_loaded($ext), extension_loaded($ext) ? 'Loaded' : 'Missing');
        }
        $dpoConfigured = (string) config('payments.dpo.company_token') !== '' && (string) config('payments.dpo.service_type') !== '';
        $simpleXmlReady = extension_loaded('simplexml');
        $add('DPO XML support', !$dpoConfigured || $simpleXmlReady, $simpleXmlReady ? 'SimpleXML loaded' : ($dpoConfigured ? 'Enable SimpleXML to use DPO' : 'DPO is not configured; SimpleXML is optional'));
        $streamsReady = filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN);
        $externalConfigured = (string) config('payments.paypal.client_id') !== '' || $dpoConfigured || (string) config('integrations.groq.api_key') !== '' || (string) config('integrations.google.client_id') !== '';
        $add('Native HTTPS stream transport', !$externalConfigured || $streamsReady, $streamsReady ? 'Available; cURL is not required' : ($externalConfigured ? 'Enable allow_url_fopen for configured external integrations' : 'No external integration is configured'));
        $add('iconv transliteration', true, extension_loaded('iconv') ? 'Available' : 'Optional; basic slug fallback is active');
        $add('HTTPS configured', str_starts_with((string) config('app.url'), 'https://') || config('app.env') !== 'production', (string) config('app.url'));
        $add('Debug off in production', !(config('app.env') === 'production' && config('app.debug')), config('app.debug') ? 'Debug on' : 'Debug off');
        $add('Demo payments disabled in production', !(config('app.env') === 'production' && config('payments.demo_enabled')), config('payments.demo_enabled') ? 'Enabled (non-production only)' : 'Disabled');
        $add('Payment provider configured', (string) config('payments.paypal.client_id') !== '' || (string) config('payments.dpo.company_token') !== '' || config('payments.demo_enabled') === true, 'At least one provider needed to take payments');
        $add('AI key configured', (string) config('integrations.groq.api_key') !== '', (string) config('integrations.groq.api_key') !== '' ? 'Key present (value hidden)' : 'Companion shows a friendly unavailable message');
        return $checks;
    }
}
