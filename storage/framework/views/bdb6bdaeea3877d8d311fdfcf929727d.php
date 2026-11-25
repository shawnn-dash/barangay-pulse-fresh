<?php $__env->startSection('title', 'Activity Logs'); ?>

<?php $__env->startSection('content'); ?>
<h2 class="text-2xl font-bold text-brand-navy mb-1">Activity Logs</h2>
<p class="text-sm text-gray-500 mb-6">Audit trail of important administrative actions.</p>

<form method="GET" class="flex flex-wrap gap-3 mb-6">
    <input type="text" name="q" value="<?php echo e(request('q')); ?>" placeholder="Search action or description…" class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm w-72">
    <select name="barangay" class="px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm">
        <option value="">All barangays</option>
        <?php $__currentLoopData = $barangays; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($b->id); ?>" <?php if((string) request('barangay') === (string) $b->id): echo 'selected'; endif; ?>><?php echo e($b->name); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2 rounded-lg text-sm">Filter</button>
</form>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead>
            <tr class="text-left text-xs font-bold text-gray-500 uppercase">
                <th class="px-6 py-3">When</th><th class="px-6 py-3">Who</th><th class="px-6 py-3">Action</th><th class="px-6 py-3">Details</th><th class="px-6 py-3">Barangay</th><th class="px-6 py-3">IP</th>
            </tr>
        </thead>
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr class="border-t border-gray-100">
                    <td class="px-6 py-3 text-gray-500 whitespace-nowrap"><?php echo e($log->created_at->format('M d, Y H:i')); ?></td>
                    <td class="px-6 py-3"><?php echo e($log->user?->name ?? 'System'); ?></td>
                    <td class="px-6 py-3 font-mono text-xs"><?php echo e($log->action); ?></td>
                    <td class="px-6 py-3"><?php echo e($log->description); ?></td>
                    <td class="px-6 py-3"><?php echo e($log->barangay?->name ?? '—'); ?></td>
                    <td class="px-6 py-3 text-gray-500"><?php echo e($log->ip_address ?? '—'); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="6" class="px-6 py-10 text-center text-gray-500">No activity found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<div class="mt-4"><?php echo e($logs->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.superadmin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse-withauth\resources\views/superadmin/activity-logs/index.blade.php ENDPATH**/ ?>