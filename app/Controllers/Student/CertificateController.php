<?php

declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\CertificateService;

final class CertificateController extends Controller
{
    public function index(Request $r): Response
    {
        page_title('Certificates');
        return $this->view('student/certificates', ['items' => (new CertificateService())->forUser((int) $this->user()['id'])], 'student');
    }

    public function show(Request $r, string $id): Response
    {
        $cert = (new CertificateService())->findForUser($id, (int) $this->user()['id']);
        if (!$cert) {
            $this->notFound();
        }
        page_title('Certificate');
        \App\Core\View::set('noindex', true);
        return $this->view('student/certificate', ['cert' => $cert], 'bare');
    }

    public function verifyForm(Request $r): Response
    {
        page_title('Verify a certificate');
        return $this->view('public/verify', ['result' => null, 'number' => '', 'searched' => false]);
    }

    public function verifyLookup(Request $r): Response
    {
        $n = strtoupper(trim((string) $r->post('number')));
        if ($n === '' || !preg_match('/^SSP-[0-9A-Z-]{6,30}$/', $n)) {
            flash('error', 'Enter a certificate number like SSP-2026-4F8A2C91D7B3E6A0.');
            return $this->redirect('/verify');
        }
        return $this->redirect('/verify/' . rawurlencode($n));
    }

    public function verify(Request $r, string $number): Response
    {
        $result = (new CertificateService())->verify($number);
        page_title('Verify a certificate');
        \App\Core\View::set('noindex', true);
        return $this->view('public/verify', ['result' => $result, 'number' => $number, 'searched' => true], 'public', $result ? 200 : 404);
    }
}
