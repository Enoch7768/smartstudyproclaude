<article class="card flat card-hover course-card">
  <div class="card-cover">
    <?= cover_html($c['cover_public_id'] ?? null, $c['id'], $c['title']) ?>
    <span class="card-pill"><?= e(delivery_label($c['delivery_type'])) ?></span>
  </div>
  <div class="card-body">
    <?php if (!empty($c['category'])): ?><span class="card-category"><?= e($c['category']) ?></span><?php endif; ?>
    <h3 class="card-title"><a href="/courses/<?= e($c['slug']) ?>"><?= e($c['title']) ?></a></h3>
    <p class="card-text"><?= e(\App\Support\Str::excerpt((string) $c['short_description'], 110)) ?></p>
    <div class="card-foot">
      <?= price_html($c) ?>
      <span class="card-note"><?= (int) $c['lesson_count'] > 0 ? (int) $c['lesson_count'] . ' lessons' : e(\App\Services\CourseService::LEVELS[$c['course_level'] ?? ''] ?? '') ?></span>
    </div>
  </div>
</article>
