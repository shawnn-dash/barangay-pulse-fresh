<?php $__env->startSection('title', $title); ?>

<?php $__env->startSection('content'); ?>
<?php $total = $counts->sum(); ?>
<div class="mb-6">
    <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / <?php echo e($title); ?></div>
    <h2 class="text-2xl font-extrabold text-brand-navy"><?php echo e($title); ?></h2>
    <p class="text-xs text-gray-500 mt-0.5">Items submitted by residents of <?php echo e(auth()->user()->barangay->name ?? 'your barangay'); ?>.</p>
</div>

<!-- Status chips -->
<div class="flex flex-wrap gap-2 mb-4">
    <a href="<?php echo e(route("admin.{$name}.index", array_filter(['type' => $type, 'q' => $term]))); ?>" class="px-4 py-1.5 rounded-full text-xs font-bold <?php echo e($status === '' ? 'bg-brand-teal text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'); ?>">All (<?php echo e($total); ?>)</a>
    <?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <a href="<?php echo e(route("admin.{$name}.index", array_filter(['status' => $s, 'type' => $type, 'q' => $term]))); ?>" class="px-4 py-1.5 rounded-full text-xs font-bold <?php echo e($status === $s ? 'bg-brand-teal text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'); ?>"><?php echo e(ucwords(str_replace('_', ' ', $s))); ?> (<?php echo e($counts[$s] ?? 0); ?>)</a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<form method="GET" action="<?php echo e(route("admin.{$name}.index")); ?>" class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm mb-6 flex flex-wrap gap-3 items-center">
    <?php if($status !== ''): ?><input type="hidden" name="status" value="<?php echo e($status); ?>"><?php endif; ?>
    <input type="text" name="q" value="<?php echo e($term); ?>" placeholder="Search reference no. or resident name..." class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-4 py-2.5 outline-none focus:ring-2 focus:ring-brand-teal w-72">
    <?php if($typeOptions): ?>
        <select name="type" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none">
            <option value="">All types</option>
            <?php $__currentLoopData = $typeOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($key); ?>" <?php if($type === (string) $key): echo 'selected'; endif; ?>><?php echo e($label); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    <?php endif; ?>
    <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2.5 rounded-xl text-xs">Filter</button>
</form>

<div class="bg-surface-card rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-gray-100 text-[10px] font-bold text-gray-400 uppercase tracking-wider bg-gray-50">
                    <th class="px-6 py-3">Reference</th><th class="px-6 py-3">Resident</th><th class="px-6 py-3">Details</th><th class="px-6 py-3">Submitted</th><th class="px-6 py-3">Status</th><th class="px-6 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 text-xs">
                <?php $__empty_1 = true; $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-gray-50/50 transition">
                        <td class="px-6 py-4 font-bold text-brand-navy whitespace-nowrap"><?php echo e($r->reference_no); ?></td>
                        <td class="px-6 py-4"><p class="font-bold text-brand-navy"><?php echo e($r->user->name); ?></p><?php if($r->user->purok): ?><p class="text-[10px] text-gray-400"><?php echo e($r->user->purok); ?></p><?php endif; ?></td>
                        <td class="px-6 py-4 text-gray-600 max-w-xs truncate"><?php echo e($r->summary()); ?></td>
                        <td class="px-6 py-4 text-gray-500 whitespace-nowrap"><?php echo e($r->created_at->format('M j, Y')); ?></td>
                        <td class="px-6 py-4"><?php echo $__env->make('transactions._badge', ['status' => $r->status], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                        <td class="px-6 py-4 text-right"><a href="<?php echo e(route("admin.{$name}.show", $r->id)); ?>" class="inline-block <?php echo e($r->status === 'pending' ? 'bg-brand-teal hover:bg-brand-tealHover text-white' : 'bg-gray-100 hover:bg-gray-200 text-gray-700'); ?> font-bold px-4 py-1.5 rounded-xl text-xs transition"><?php echo e($r->status === 'pending' ? 'Review' : 'Open'); ?></a></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="6" class="px-6 py-12 text-center text-gray-400">Nothing found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="px-6 py-4 border-t border-gray-100 text-xs text-gray-500">
        <p class="mb-3">Showing <?php echo e($records->count()); ?> of <?php echo e($records->total()); ?></p>
        <?php echo e($records->links()); ?>

    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/admin/transactions/index.blade.php ENDPATH**/ ?>