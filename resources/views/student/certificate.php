<div class="no-print row" style="justify-content:center;padding:1rem;gap:.75rem">
  <button class="btn btn-primary" type="button" id="print-btn">Print or save as PDF</button>
  <a class="btn" href="/dashboard/certificates">My certificates</a>
</div>
<article class="cert" aria-label="SmartStudyPro certificate of achievement">
  <header>
    <div class="cert-brand"><img src="<?= e(asset('images/smartstudypro-logo.png')) ?>" alt="SmartStudyPro" width="190" height="48"></div>
    <p class="cert-kicker">A record of learning and achievement</p>
    <h1 class="cert-title">Certificate of Achievement</h1>
    <div class="cert-rule" aria-hidden="true"><span>✦</span></div>
    <p class="cert-intro">This certificate is proudly presented to</p>
  </header>
  <section>
    <div class="name"><?= e($cert['student_name_snapshot']) ?></div>
    <p class="cert-completion">In recognition of successfully completing the learning programme</p>
    <h2 class="cert-course"><?= e($cert['course_title_snapshot']) ?></h2>
  </section>
  <footer>
    <div class="cert-rule" aria-hidden="true"><span>✦</span></div>
    <div class="cert-bottom">
      <div class="cert-meta-block"><span class="cert-meta-label">Date awarded</span><span class="cert-meta-value"><?= e(local_time($cert['issued_at'], 'j F Y')) ?></span></div>
      <div class="cert-seal" aria-label="Issued by SmartStudyPro">
        <div><svg viewBox="0 0 48 48" fill="none" aria-hidden="true"><path d="M24 4 29 9.2 36.2 8.5 38 15.5 44 20 41 26.5 43 33.5 36.2 36.2 32.5 42.5 25.5 40.5 19 44 14.5 38 7.5 36 8 28.8 4 23 9 17.5 9 10.5 16.2 9.5 24 4Z" stroke="currentColor" stroke-width="1.5"/><path d="m15 24 6 6 12-13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><small>AUTHENTIC</small></div>
      </div>
      <div class="cert-meta-block" style="text-align:right"><span class="cert-meta-label">Credential number</span><span class="cert-meta-value"><?= e($cert['certificate_number']) ?></span></div>
    </div>
    <p class="cert-verify">Verify this credential at <a href="<?= e(abs_url('/verify/' . $cert['certificate_number'])) ?>"><?= e(abs_url('/verify/' . $cert['certificate_number'])) ?></a></p>
    <?php if ($cert['revoked_at']): ?><p class="cert-revoked">This certificate has been revoked</p><?php endif; ?>
  </footer>
</article>
<script src="<?= e(asset('js/print.js')) ?>" defer></script>