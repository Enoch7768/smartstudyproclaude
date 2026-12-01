<article class="card flat card-hover course-card">
  <?= cover_html($c['cover_public_id'] ?? null, $c['id'], $c['title']) ?>
  <div class="card-body">
    <div class="card-meta">
      <span class="tag"><?= e(delivery_label($c['delivery_type'])) ?></span>
      <?php if (!empty($c['category'])): ?><span class="small muted"><?= e($c['category']) ?></span><?php endif; ?>
    </div>
    <h3 class="card-title"><a href="/courses/<?= e($c['slug']) ?>"><?= e($c['title']) ?></a></h3>
    <p class="small muted"><?= e(\App\Support\Str::excerpt((string) $c['short_description'], 110)) ?></p>
    <div class="card-foot">
      <?= price_html($c) ?>
      <span class="small muted"><?= (int) $c['lesson_count'] > 0 ? (int) $c['lesson_count'] . ' lessons' : e(\App\Services\CourseService::LEVELS[$c['course_level'] ?? ''] ?? '') ?></span>
    </div>
  </div>
</article>
