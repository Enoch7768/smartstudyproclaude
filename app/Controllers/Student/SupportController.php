<?php

declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\AuditService;
use App\Services\MediaService;
use App\Services\SupportDeskService;
use App\Support\Clock;
use RuntimeException;

final class SupportController extends Controller
{
    public function index(Request $r): Response
    {
        $requests = (new SupportDeskService())->studentRequests((int) $this->user()['id']);
        page_title('Academic support');
        return $this->view('student/support', ['requests' => $requests], 'student');
    }

    public function create(Request $r): Response
    {
        page_title('Request academic support');
        return $this->view('student/support-new', []);
    }

    public function store(Request $r): Response
    {
        $v = Validator::make($r->post, [
            'category' => 'required|in:homework_help,science_project,academic_guidance',
            'subject_area' => 'required|min:2|max:100',
            'academic_level' => 'required|min:2|max:80',
            'title' => 'required|min:5|max:140',
            'description' => 'required|min:20|max:5000',
            'deadline_at' => 'nullable|date',
        ]);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/dashboard/support/new');
        }
        $files = $r->fileList('attachments');
        if (count($files) > 5) {
            flash('error', 'Attach up to five files to one request.');
            return $this->redirect('/dashboard/support/new');
        }
        $user = $this->user();
        $mediaIds = [];
        try {
            foreach ($files as $file) {
                if (strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION)) === 'zip') {
                    throw new RuntimeException('ZIP archives are not accepted. Attach the individual documents instead.');
                }
                $media = (new MediaService())->fromUpload($file, 'private', (int) $user['id'], null, ['documents', 'images']);
                $mediaIds[] = (int) $media['id'];
            }
            $data = $v->data();
            $data['deadline_at'] = $data['deadline_at'] ? Clock::localToUtc((string) $data['deadline_at']) : null;
            $request = (new SupportDeskService())->createRequest((int) $user['id'], $data, $mediaIds);
        } catch (RuntimeException $e) {
            foreach ($mediaIds as $id) {
                (new MediaService())->delete($id);
            }
            flash('error', $e->getMessage());
            return $this->redirect('/dashboard/support/new');
        }
        flash('success', 'Your request has been sent. We will keep all updates here.');
        return $this->redirect('/dashboard/support/' . $request['public_id']);
    }

    public function show(Request $r, string $id): Response
    {
        $svc = new SupportDeskService();
        $request = $svc->findForStudent($id, (int) $this->user()['id']);
        if (!$request) {
            $this->notFound();
        }
        page_title($request['title']);
        return $this->view('student/support-show', [
            'request' => $request,
            'messages' => $svc->messages((int) $request['id']),
            'history' => $svc->history((int) $request['id']),
            'attachments' => $svc->attachments((int) $request['id']),
            'quotes' => $svc->quotes((int) $request['id']),
        ], 'student');
    }

    public function reply(Request $r, string $id): Response
    {
        $svc = new SupportDeskService();
        $request = $svc->findForStudent($id, (int) $this->user()['id']);
        if (!$request) {
            $this->notFound();
        }
        $body = trim((string) $r->post('body', ''));
        $files = $r->fileList('attachments');
        if (mb_strlen($body) > 5000 || count($files) > 5) {
            flash('error', 'Messages are limited to 5,000 characters and five attachments.');
            return $this->redirect('/dashboard/support/' . $id);
        }
        $user = $this->user();
        $mediaIds = [];
        try {
            foreach ($files as $file) {
                if (strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION)) === 'zip') {
                    throw new RuntimeException('ZIP archives are not accepted. Attach the individual documents instead.');
                }
                $media = (new MediaService())->fromUpload($file, 'private', (int) $user['id'], null, ['documents', 'images']);
                $mediaIds[] = (int) $media['id'];
            }
            $svc->reply((int) $request['id'], (int) $user['id'], 'student', $body, $mediaIds);
        } catch (RuntimeException $e) {
            foreach ($mediaIds as $mediaId) {
                (new MediaService())->delete($mediaId);
            }
            flash('error', $e->getMessage());
            return $this->redirect('/dashboard/support/' . $id);
        }
        flash('success', 'Your reply has been added.');
        return $this->redirect('/dashboard/support/' . $id);
    }

    public function quoteDecision(Request $r, string $id, string $quoteId): Response
    {
        try {
            $order = (new SupportDeskService())->decideQuote($id, (int) $quoteId, (int) $this->user()['id'], (string) $r->post('decision'));
            if ($order) {
                flash('success', 'Quote accepted. Complete payment to start your support work.');
                return $this->redirect('/dashboard/orders/' . $order['public_id']);
            }
            flash('success', 'Quote declined. You can continue the conversation with our team.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/dashboard/support/' . $id);
    }

    public function attachment(Request $r, string $id, string $attachmentId): Response
    {
        $media = (new SupportDeskService())->attachmentForStudent($id, (int) $attachmentId, (int) $this->user()['id']);
        if (!$media) {
            $this->notFound();
        }
        try {
            $path = (new MediaService())->path($media);
        } catch (RuntimeException) {
            $this->notFound();
        }
        AuditService::activity('support.attachment_download', 'support_request', (int) $media['request_id'], [], (int) $this->user()['id']);
        return Response::file($path, $media['original_name'], $media['mime_type'], false, $r);
    }
}
