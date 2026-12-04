
<div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
    <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider mb-4">Status History</h3>
    <ol class="space-y-4">
        <?php $__empty_1 = true; $__currentLoopData = $record->statusHistory; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $entry): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php
                $who = $entry->actor
                    ? (($audience === 'resident' && ! $entry->actor->isResidentArea()) ? 'Barangay staff' : $entry->actor->name)
                    : 'System';
            ?>
            <li class="flex gap-3">
                <span class="mt-1.5 w-2.5 h-2.5 rounded-full bg-brand-teal shrink-0"></span>
                <div class="text-xs">
                    <p class="font-bold text-brand-navy">
                        <?php echo e(ucwords(str_replace('_', ' ', $entry->to_status))); ?>

                        <?php if($entry->from_status === $entry->to_status): ?><span class="font-normal text-gray-400">(update)</span><?php endif; ?>
                    </p>
                    <?php if($entry->remarks): ?><p class="text-gray-600 mt-0.5"><?php echo e($entry->remarks); ?></p><?php endif; ?>
                    <p class="text-[10px] text-gray-400 mt-0.5"><?php echo e($who); ?> · <?php echo e($entry->created_at->format('M j, Y g:i A')); ?></p>
                </div>
            </li>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <li class="text-xs text-gray-400">No history yet.</li>
        <?php endif; ?>
    </ol>
</div>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\transactions\_timeline.blade.php ENDPATH**/ ?>