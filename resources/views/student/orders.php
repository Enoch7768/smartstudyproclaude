<div class="page-head ssp-student-page-head"><h1>Orders</h1></div>
<?php if (!$orders): ?><?php component('empty', ['title' => 'No orders yet', 'text' => 'Your purchases and enrolments will be listed here.', 'icon' => 'package', 'action_url' => '/courses', 'action_label' => 'Browse courses']); ?>
<?php else: ?><div class="table-wrap ssp-student-table"><table class="table"><thead><tr><th>Order</th><th>Date</th><th>Status</th><th class="right">Total</th><th><span class="sr-only">Open</span></th></tr></thead><tbody>
<?php foreach ($orders as $o): ?><tr><td><strong><?= e($o['order_number']) ?></strong></td><td><?= e(local_time($o['created_at'], 'j M Y, H:i')) ?></td><td><?= status_badge($o['status']) ?></td><td class="num"><?= e(money((int) $o['total_minor'], $o['currency'])) ?></td><td class="right"><a class="btn btn-sm" href="/dashboard/orders/<?= e($o['public_id']) ?>">View</a></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
