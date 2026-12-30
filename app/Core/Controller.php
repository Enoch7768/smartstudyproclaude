<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function view(string $template, array $data = [], string $layout = 'public', int $status = 200): Response
    {
        if ($layout === 'admin' && !isset($data['navGroups'])) {
            $data['navGroups'] = [
                'Overview' => [
                    ['/admin', 'Dashboard', 'grid', true],
                ],
                'Learning' => [
                    ['/admin/courses', 'Courses', 'book', false],
                    ['/admin/sessions', 'Live sessions', 'calendar', false],
                    ['/admin/users', 'Students', 'users', false],
                    ['/admin/support', 'Academic support', 'message', false],
                ],
                'Commerce' => [
                    ['/admin/products', 'Products', 'package', false],
                    ['/admin/orders', 'Orders', 'cart', false],
                    ['/admin/payments', 'Payments', 'card', false],
                    ['/admin/reimbursements', 'Reimbursements', 'activity', false],
                ],
                'Content & Insights' => [
                    ['/admin/pages', 'Pages', 'file', false],
                    ['/admin/storefront', 'Storefront', 'layout', false],
                    ['/admin/media', 'Media', 'image', false],
                    ['/admin/reports', 'Reports', 'chart', false],
                ],
                'Configuration' => [
                    ['/admin/settings', 'Settings', 'tool', false],
                    ['/account/security', 'Account security', 'shield', false],
                ],
            ];
        }
        return Response::html(View::render($template, $data, $layout), $status);
    }

    protected function redirect(string $to): Response
    {
        return Response::redirect($to);
    }

    protected function json(array $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function fail(array $errors, array $input, string $to): Response
    {
        $input = array_filter($input, fn ($k) => !preg_match('/pass|^_csrf$/i', (string) $k), ARRAY_FILTER_USE_KEY);
        foreach ($input as $k => $v) {
            if (is_array($v)) {
                unset($input[$k]);
            }
        }
        session()->flash('errors', $errors);
        session()->flash('old', $input);
        return Response::redirect($to);
    }

    protected function user(): array
    {
        return auth()->user() ?? throw new HttpException(401, 'Sign in required');
    }

    protected function notFound(): never
    {
        throw new HttpException(404, 'Not found');
    }

    protected function forbidden(): never
    {
        throw new HttpException(403, 'Forbidden');
    }
}
