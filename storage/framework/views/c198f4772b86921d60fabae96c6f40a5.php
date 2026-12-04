<?php $__env->startSection('title', 'My Transactions'); ?>
<?php $__env->startSection('header', 'My Transactions'); ?>
<?php $__env->startSection('sub-header', 'Barangay: ' . (auth()->user()->barangay->name ?? '')); ?>

<?php $__env->startSection('content'); ?>
<?php
    $tabs = ['' => 'All', 'service' => 'Service Requests', 'blotter' => 'Blotter', 'health' => 'Health', 'report' => 'Reports', 'event' => 'Events'];
    $totalCount = $counts->sum();
?>

<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm"><p class="text-[10px] font-bold text-gray-400 uppercase">Total</p><p class="text-2xl font-extrabold text-brand-navy mt-1"><?php echo e($totalCount); ?></p></div>
    <div class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm"><p class="text-[10px] font-bold text-gray-400 uppercase">Pending</p><p class="text-2xl font-extrabold text-yellow-600 mt-1"><?php echo e($counts['pending'] ?? 0); ?></p></div>
    <div class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm"><p class="text-[10px] font-bold text-gray-400 uppercase">In Progress</p><p class="text-2xl font-extrabold text-blue-600 mt-1"><?php echo e(($counts['under_review'] ?? 0) + ($counts['in_progress'] ?? 0) + ($counts['scheduled'] ?? 0) + ($counts['rescheduled'] ?? 0)); ?></p></div>
    <div class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm"><p class="text-[10px] font-bold text-gray-400 uppercase">Done</p><p class="text-2xl font-extrabold text-green-600 mt-1"><?php echo e(($counts['approved'] ?? 0) + ($counts['completed'] ?? 0) + ($counts['resolved'] ?? 0)); ?></p></div>
</div>

<div class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm mb-6 space-y-4">
    <div class="flex flex-wrap gap-2">
        <?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e(route('resident.transactions', array_filter(['type' => $key, 'status' => $status, 'q' => $term]))); ?>"
               class="px-4 py-1.5 rounded-full text-xs font-bold transition <?php echo e(($kind ?? '') === $key ? 'bg-brand-teal text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'); ?>"><?php echo e($label); ?></a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <form method="GET" action="<?php echo e(route('resident.transactions')); ?>" class="flex flex-wrap gap-3">
        <?php if($kind): ?><input type="hidden" name="type" value="<?php echo e($kind); ?>"><?php endif; ?>
        <input type="text" name="q" value="<?php echo e($term); ?>" placeholder="Search by reference number..." class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-4 py-2.5 outline-none focus:ring-2 focus:ring-brand-teal w-64">
        <select name="status" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none">
            <option value="">All statuses</option>
            <?php $__currentLoopData = ['pending','under_review','in_progress','scheduled','approved','rescheduled','registered','attended','completed','resolved','rejected','dismissed','absent','cancelled']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($s); ?>" <?php if($status === $s): echo 'selected'; endif; ?>><?php echo e(ucwords(str_replace('_', ' ', $s))); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2.5 rounded-xl text-xs">Filter</button>
    </form>
</div>

<div class="bg-surface-card rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left whitespace-nowrap">
            <thead class="text-xs text-gray-400 uppercase bg-gray-50 border-b border-gray-100 font-semibold">
                <tr><th class="px-6 py-4">Service</th><th class="px-6 py-4">Reference No.</th><th class="px-6 py-4">Date</th><th class="px-6 py-4">Status</th><th class="px-6 py-4"></th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php $__empty_1 = true; $__currentLoopData = $transactions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4"><p class="font-bold text-gray-900"><?php echo e(\App\Support\TransactionFeed::label($row)); ?></p><p class="text-[11px] text-gray-400 max-w-xs truncate"><?php echo e($row->summary); ?></p></td>
                        <td class="px-6 py-4 text-gray-500 font-medium select-all"><?php echo e($row->reference_no); ?></td>
                        <td class="px-6 py-4 text-gray-500 font-medium"><?php echo e(\Illuminate\Support\Carbon::parse($row->created_at)->format('M j, Y')); ?></td>
                        <td class="px-6 py-4"><?php echo $__env->make('transactions._badge', ['status' => $row->status], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                        <td class="px-6 py-4 text-right"><a href="<?php echo e(route(\App\Support\TransactionFeed::routeName($row->kind), \App\Support\TransactionFeed::linkParam($row))); ?>" class="text-teal-600 font-bold hover:underline">Details</a></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="5" class="px-6 py-12 text-center text-gray-400">Nothing here yet. <a href="<?php echo e(route('resident.services')); ?>" class="text-teal-600 font-bold">Request a service</a> to get started.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="px-6 py-4 border-t border-gray-100"><?php echo e($transactions->links()); ?></div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\resident\transactions\index.blade.php ENDPATH**/ ?>