<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\AuditService;
use App\Services\MediaService;
use App\Services\SupportDeskService;
use App\Support\Clock;
use App\Support\Money;
use RuntimeException;

final class SupportController extends Controller
{
    public function index(Request $r): Response
    {
        $status = (string) $r->query('status', '');
        $priority = (string) $r->query('priority', '');
        $query = trim(mb_substr((string) $r->query('q', ''), 0, 100));
        $svc = new SupportDeskService();
        page_title('Academic support');
        return $this->view('admin/support', [
            'requests' => $svc->adminRequests($status, $query, $priority),
            'status' => $status, 'priority' => $priority, 'query' => $query,
            'statuses' => SupportDeskService::STATUSES, 'priorities' => SupportDeskService::PRIORITIES,
        ], 'admin');
    }

    public function show(Request $r, string $id): Response
    {
        $svc = new SupportDeskService();
        $request = $svc->findForAdmin($id);
        if (!$request) {
            $this->notFound();
        }
        page_title('Support · ' . $request['title']);
        return $this->view('admin/support-show', [
            'request' => $request,
            'messages' => $svc->messages((int) $request['id'], true),
            'history' => $svc->history((int) $request['id'], true),
            'attachments' => $svc->attachments((int) $request['id'], true),
            'quotes' => $svc->quotes((int) $request['id']),
            'statuses' => SupportDeskService::STATUSES,
            'priorities' => SupportDeskService::PRIORITIES,
        ], 'admin');
    }

    public function status(Request $r, string $id): Response
    {
        $status = (string) $r->post('status');
        $note = trim((string) $r->post('note', ''));
        try {
            (new SupportDeskService())->setStatus($id, (int) auth()->id(), $status, $note);
            flash('success', 'Request status updated.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/admin/support/' . $id);
    }

    public function priority(Request $r, string $id): Response
    {
        try {
            (new SupportDeskService())->setPriority($id, (int) auth()->id(), (string) $r->post('priority'));
            flash('success', 'Priority updated.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/admin/support/' . $id);
    }

    public function reply(Request $r, string $id): Response
    {
        $svc = new SupportDeskService();
        $request = $svc->findForAdmin($id);
        if (!$request) {
            $this->notFound();
        }
        $body = trim((string) $r->post('body', ''));
        $internal = $r->post('visibility') === 'internal';
        $files = $r->fileList('attachments');
        if (mb_strlen($body) > 5000 || count($files) > 5) {
            flash('error', 'Messages are limited to 5,000 characters and five attachments.');
            return $this->redirect('/admin/support/' . $id);
        }
        $adminId = (int) auth()->id();
        $mediaIds = [];
        try {
            foreach ($files as $file) {
                if (strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION)) === 'zip') {
                    throw new RuntimeException('ZIP archives are not accepted. Attach the individual documents instead.');
                }
                $media = (new MediaService())->fromUpload($file, 'private', $adminId, null, ['documents', 'images']);
                $mediaIds[] = (int) $media['id'];
            }
            $svc->reply((int) $request['id'], $adminId, 'admin', $body, $mediaIds, $internal);
        } catch (RuntimeException $e) {
            foreach ($mediaIds as $mediaId) {
                (new MediaService())->delete($mediaId);
            }
            flash('error', $e->getMessage());
            return $this->redirect('/admin/support/' . $id);
        }
        flash('success', $internal ? 'Internal note saved.' : 'Reply sent to the student.');
        return $this->redirect('/admin/support/' . $id);
    }

    public function quote(Request $r, string $id): Response
    {
        $request = (new SupportDeskService())->findForAdmin($id);
        if (!$request) {
            $this->notFound();
        }
        $v = Validator::make($r->post, [
            'amount' => 'required|numeric|min:0.01|max:100000000',
            'description' => 'required|min:5|max:1000',
            'expires_at' => 'nullable|date',
        ]);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/admin/support/' . $id);
        }
        $d = $v->data();
        try {
            $quoteId = (new SupportDeskService())->createQuote(
                $id, (int) auth()->id(), Money::toMinor($d['amount'], (string) config('app.currency')),
                (string) config('app.currency'), $d['description'],
                $d['expires_at'] ? Clock::localToUtc($d['expires_at']) : null
            );
            flash('success', 'Quote sent to the student.');
            AuditService::admin('support.quote_created', 'support_quote', $quoteId);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/admin/support/' . $id);
    }

    public function attachment(Request $r, string $id, string $attachmentId): Response
    {
        $media = (new SupportDeskService())->attachmentForAdmin($id, (int) $attachmentId);
        if (!$media) {
            $this->notFound();
        }
        try {
            $path = (new MediaService())->path($media);
        } catch (RuntimeException) {
            $this->notFound();
        }
        AuditService::admin('support.attachment_download', 'support_request', null, null, ['attachment_id' => (int) $attachmentId]);
        return Response::file($path, $media['original_name'], $media['mime_type'], false, $r);
    }
}
