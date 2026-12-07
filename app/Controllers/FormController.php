<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\PageService;
use App\Services\SettingsService;
use RuntimeException;
use Throwable;

final class FormController extends Controller
{
    public function submit(Request $r): Response
    {
        $pageId = filter_var($r->post('page_id'), FILTER_VALIDATE_INT);
        $nodeId = trim((string) $r->post('node_id', ''));
        if ($pageId === false || $pageId === null || $pageId < 1 || !preg_match('/^[A-Za-z0-9_-]{1,64}$/', $nodeId)) $this->notFound();
        $page = db()->one("SELECT * FROM pages WHERE id = ? AND status = 'published' AND published_revision_id IS NOT NULL AND is_system = 0", [$pageId]);
        if (!$page) $this->notFound();
        $snapshot = (new PageService())->publishedContent($page);
        $node = $this->findNode((array) ($snapshot['document']['nodes'] ?? []), $nodeId);
        if (!$node || ($node['type'] ?? '') !== 'form' || !is_array($node['props']['fields'] ?? null)) $this->notFound();
        $fields = $node['props']['fields'];
        $returnTo = $page['page_type'] === 'home' ? '/' : '/' . $page['slug'];

        if (trim((string) $r->post('website', '')) !== '') {
            flash('success', (string) ($node['props']['successMessage'] ?? 'Thanks — your response has been received.'));
            return $this->redirect($returnTo);
        }
        if (app('rate')->hit('site-form:' . $pageId . ':' . $nodeId . ':' . $r->ip(), 3600) > 5) {
            flash('error', 'Too many submissions. Please try again later.');
            return $this->redirect($returnTo);
        }

        $values = [];
        $errors = [];
        foreach ($fields as $field) {
            $id = (string) $field['id'];
            $type = (string) $field['type'];
            $label = (string) $field['label'];
            $key = 'field_' . $id;
            if ($type === 'checkbox') {
                $value = $r->post($key) === '1';
                if (!empty($field['required']) && !$value) $errors[] = $label . ' must be checked.';
            } else {
                $raw = $r->post($key, '');
                if (!is_string($raw)) {
                    $errors[] = $label . ' is invalid.';
                    continue;
                }
                $value = trim($raw);
                if (mb_strlen($value) > 2000) {
                    $errors[] = $label . ' is too long.';
                    continue;
                }
                if (!empty($field['required']) && $value === '') $errors[] = $label . ' is required.';
                if ($value !== '' && $type === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) $errors[] = $label . ' must be a valid email address.';
                if ($value !== '' && $type === 'url' && !filter_var($value, FILTER_VALIDATE_URL)) $errors[] = $label . ' must be a valid URL.';
                if ($value !== '' && $type === 'number' && !is_numeric($value)) $errors[] = $label . ' must be a number.';
                if ($value !== '' && $type === 'select' && !in_array($value, (array) ($field['options'] ?? []), true)) $errors[] = $label . ' contains an invalid choice.';
                if ($value !== '' && $type === 'date') {
                    $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                    if (!$date || $date->format('Y-m-d') !== $value) $errors[] = $label . ' must be a valid date.';
                }
            }
            $values[$id] = ['label' => $label, 'value' => $value];
        }
        if ($errors) {
            flash('error', implode(' ', $errors));
            return $this->redirect($returnTo);
        }

        $json = json_encode($values, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) {
            flash('error', 'Your response could not be saved. Please try again.');
            return $this->redirect($returnTo);
        }
        db()->insert('form_submissions', [
            'page_id' => (int) $pageId,
            'node_id' => $nodeId,
            'fields_json' => $json,
            'ip_hash' => hash('sha256', $r->ip()),
            'user_agent' => $r->userAgent(),
            'created_at' => \App\Support\Clock::nowUtc(),
        ]);

        $recipient = (string) SettingsService::get('contact_email');
        if ($recipient !== '') {
            $lines = [];
            foreach ($values as $item) $lines[] = $item['label'] . ': ' . (is_bool($item['value']) ? ($item['value'] ? 'Yes' : 'No') : $item['value']);
            try {
                app('mailer')->send($recipient, 'Website form: ' . preg_replace('/[\r\n]+/', ' ', (string) ($node['props']['title'] ?? 'New response')), implode("\n", $lines));
            } catch (Throwable) {
            }
        }
        flash('success', (string) ($node['props']['successMessage'] ?? 'Thanks — your response has been received.'));
        return $this->redirect($returnTo . '#form-' . $nodeId);
    }

    private function findNode(array $nodes, string $id): ?array
    {
        foreach ($nodes as $node) {
            if (!is_array($node)) continue;
            if (($node['id'] ?? null) === $id) return $node;
            $found = $this->findNode((array) ($node['children'] ?? []), $id);
            if ($found) return $found;
        }
        return null;
    }
}
