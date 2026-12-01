
<?php
    $total = array_sum($items);
    $max = max(1, max($items ?: [0]));
?>
<?php if($total === 0): ?>
    <p class="text-sm text-gray-400 py-4 text-center">Nothing to show yet.</p>
<?php else: ?>
    <ul class="space-y-3">
        <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li>
                <div class="flex justify-between text-xs mb-1">
                    <span class="font-semibold text-gray-600"><?php echo e($label); ?></span>
                    <span class="font-bold text-brand-navy"><?php echo e($value); ?> <span class="font-normal text-gray-400">(<?php echo e(round($value / $total * 100)); ?>%)</span></span>
                </div>
                <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-full rounded-full <?php echo e(($colors ?? [])[$label] ?? 'bg-brand-teal'); ?>" style="width: <?php echo e($value === 0 ? 0 : max(3, round($value / $max * 100))); ?>%"></div>
                </div>
            </li>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </ul>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/partials/bar-list.blade.php ENDPATH**/ ?>