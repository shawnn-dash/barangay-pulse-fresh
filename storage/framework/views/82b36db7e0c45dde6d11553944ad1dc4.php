
<?php
    $max = max(1, collect($trend)->max('total'));
    $sum = collect($trend)->sum('total');
?>
<div role="img" aria-label="<?php echo e($title ?? 'Transactions per month'); ?>: <?php echo e(collect($trend)->map(fn ($m) => $m['month'].' '.$m['total'])->implode(', ')); ?>">
    <?php if($sum === 0): ?>
        <p class="text-sm text-gray-400 py-10 text-center">No transactions in the last <?php echo e(count($trend)); ?> months yet.</p>
    <?php else: ?>
        <div class="flex items-end gap-3 h-44">
            <?php $__currentLoopData = $trend; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="flex-1 h-full flex flex-col justify-end items-center gap-1 min-w-0"
                     title="<?php echo e($m['month']); ?>: <?php echo e($m['total']); ?> total (Services <?php echo e($m['by_type']['service']); ?>, Blotter <?php echo e($m['by_type']['blotter']); ?>, Health <?php echo e($m['by_type']['health']); ?>, Reports <?php echo e($m['by_type']['report']); ?>)">
                    <span class="text-xs font-bold text-brand-navy"><?php echo e($m['total']); ?></span>
                    <div class="w-full rounded-t-lg <?php echo e($loop->last ? 'bg-brand-teal' : 'bg-brand-navy/70'); ?>"
                         style="height: <?php echo e($m['total'] === 0 ? 2 : max(4, round($m['total'] / $max * 100))); ?>%"></div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <div class="flex gap-3 mt-2">
            <?php $__currentLoopData = $trend; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <span class="flex-1 text-center text-[11px] font-semibold text-gray-400 uppercase"><?php echo e($m['label']); ?></span>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>
</div>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/partials/trend-chart.blade.php ENDPATH**/ ?>