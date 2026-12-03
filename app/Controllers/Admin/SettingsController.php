<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\AuditService;
use App\Services\SettingsService;

final class SettingsController extends Controller
{
    public function edit(Request $r): Response
    {
        $nav = fn (string $k) => implode("\n", array_map(fn ($i) => $i['label'] . ' | ' . $i['url'], SettingsService::nav($k)));
        page_title('Settings');
        return $this->view('admin/settings', [
            'tagline' => SettingsService::get('site_tagline'), 'email' => SettingsService::get('contact_email'), 'phone' => SettingsService::get('contact_phone'), 'address' => SettingsService::get('contact_address'),
            'aiLimit' => SettingsService::get('ai_daily_token_limit'), 'navMain' => $nav('nav_main'), 'navFooter' => $nav('nav_footer'),
            'integrations' => [
                'PayPal' => config('payments.paypal.client_id') !== null && config('payments.paypal.client_id') !== '',
                'DPO Pay' => config('payments.dpo.company_token') !== null && config('payments.dpo.company_token') !== '',
                'Groq AI' => (string) config('integrations.groq.api_key') !== '',
                'Zoom' => (string) config('integrations.zoom.account_id') !== '',
                'Google Meet' => (string) config('integrations.google.refresh_token') !== '',
            ],
        ], 'admin');
    }

    public function update(Request $r): Response
    {
        $v = Validator::make($r->post, ['site_tagline' => 'required|max:140', 'contact_email' => 'required|email|max:190', 'contact_phone' => 'nullable|max:40', 'contact_address' => 'nullable|max:240', 'ai_daily_token_limit' => 'nullable|int|min:0|max:10000000']);
        $errors = $v->errors();
        $main = $this->parseNav((string) $r->post('nav_main'), 'nav_main', $errors);
        $footer = $this->parseNav((string) $r->post('nav_footer'), 'nav_footer', $errors);
        if ($errors) {
            return $this->fail($errors, $r->post, '/admin/settings');
        }
        $d = $v->data();
        SettingsService::set('site_tagline', $d['site_tagline']);
        SettingsService::set('contact_email', $d['contact_email']);
        SettingsService::set('contact_phone', (string) $d['contact_phone']);
        SettingsService::set('contact_address', (string) $d['contact_address']);
        SettingsService::set('ai_daily_token_limit', $d['ai_daily_token_limit'] === null ? '' : (string) $d['ai_daily_token_limit']);
        SettingsService::set('nav_main', $main);
        SettingsService::set('nav_footer', $footer);
        AuditService::admin('settings.update', 'settings', null, null, ['keys' => 'site, contact, ai limit, navigation']);
        flash('success', 'Settings saved.');
        return $this->redirect('/admin/settings');
    }

    private function parseNav(string $text, string $field, array &$errors): array
    {
        $items = [];
        foreach (preg_split('/\R/', trim($text)) ?: [] as $line) {
            if (trim($line) === '') {
                continue;
            }
            [$label, $url] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
            if ($label === '' || mb_strlen($label) > 40 || !SettingsService::validNavUrl($url)) {
                $errors[$field] = 'Each line must look like: Label | /path or Label | https://example.com';
                return [];
            }
            $items[] = ['label' => $label, 'url' => $url];
        }
        if (count($items) > 10) {
            $errors[$field] = 'Use at most 10 links.';
        }
        return $items;
    }
}
