<?php $__env->startSection('title', 'Super Admin Dashboard'); ?>

<?php $__env->startSection('content'); ?>
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-brand-navy">Platform Overview</h2>
        <p class="text-sm text-gray-500"><?php echo e($selected ? 'Showing: '.$selected->name : 'All barangays'); ?></p>
    </div>
    <form method="GET" action="<?php echo e(route('superadmin.dashboard')); ?>" class="flex items-center gap-2">
        <label for="barangay" class="text-xs font-bold text-brand-navy">Barangay</label>
        <select name="barangay" id="barangay" onchange="this.form.submit()" class="px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm">
            <option value="">All barangays</option>
            <?php $__currentLoopData = $barangays; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($b->id); ?>" <?php if($selected && (int) $selected->id === (int) $b->id): echo 'selected'; endif; ?>><?php echo e($b->name); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </form>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
        <p class="text-xs font-bold text-gray-500 uppercase">Barangays</p>
        <p class="text-3xl font-bold text-brand-navy mt-2"><?php echo e($stats['barangays_total']); ?></p>
        <p class="text-xs text-gray-500 mt-1"><?php echo e($stats['barangays_active']); ?> active</p>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
        <p class="text-xs font-bold text-gray-500 uppercase">Registered Residents</p>
        <p class="text-3xl font-bold text-brand-navy mt-2"><?php echo e($stats['residents']); ?></p>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
        <p class="text-xs font-bold text-gray-500 uppercase">Barangay Admins</p>
        <p class="text-3xl font-bold text-brand-navy mt-2"><?php echo e($stats['admins']); ?></p>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
        <p class="text-xs font-bold text-gray-500 uppercase">Pending Verifications</p>
        <p class="text-3xl font-bold text-brand-navy mt-2"><?php echo e($stats['pending_verifications']); ?></p>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
        <p class="text-xs font-bold text-gray-500 uppercase">Pending Transactions</p>
        <p class="text-3xl font-bold text-brand-navy mt-2"><?php echo e($stats['pending_transactions']); ?></p>
        <p class="text-xs text-gray-500 mt-1">requests, reports, appointments</p>
    </div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm"><p class="text-xs font-bold text-gray-500 uppercase">Announcements</p><p class="text-3xl font-bold text-brand-navy mt-2"><?php echo e($stats['announcements_published']); ?></p><p class="text-xs text-gray-500 mt-1">published</p></div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm"><p class="text-xs font-bold text-gray-500 uppercase">Activities</p><p class="text-3xl font-bold text-brand-navy mt-2"><?php echo e($stats['activities_total']); ?></p><p class="text-xs text-gray-500 mt-1">not archived</p></div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm"><p class="text-xs font-bold text-gray-500 uppercase">Projects</p><p class="text-3xl font-bold text-brand-navy mt-2"><?php echo e($stats['projects_published']); ?></p><p class="text-xs text-gray-500 mt-1">published</p></div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm"><p class="text-xs font-bold text-gray-500 uppercase">Community Reports</p><p class="text-3xl font-bold text-brand-navy mt-2"><?php echo e($stats['reports_total']); ?></p></div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm"><p class="text-xs font-bold text-gray-500 uppercase">Freedom Wall Posts</p><p class="text-3xl font-bold text-brand-navy mt-2"><?php echo e($stats['feedback_posts']); ?></p></div>
</div>

<?php if(! $selected && $stats['unassigned_users'] > 0): ?>
    <div class="mb-8 p-4 rounded-lg bg-amber-50 text-amber-800 text-sm">
        <?php echo e($stats['unassigned_users']); ?> account(s) are not assigned to a barangay and cannot sign in.
        <a href="<?php echo e(route('superadmin.residents.index', ['barangay' => 'none'])); ?>" class="font-bold underline">Assign them</a>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
        <h3 class="font-bold text-brand-navy">Transactions per Month</h3>
        <p class="text-xs text-gray-400 mb-5"><?php echo e($selected ? $selected->name : 'All barangays'); ?>, last 6 months.</p>
        <?php echo $__env->make('partials.trend-chart', ['trend' => $trend, 'title' => 'Transactions per month'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>
    <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
        <h3 class="font-bold text-brand-navy mb-4">Where Everything Stands</h3>
        <?php echo $__env->make('partials.bar-list', ['items' => $breakdown, 'colors' => ['Waiting' => 'bg-yellow-400', 'In process' => 'bg-blue-500', 'Done' => 'bg-brand-teal', 'Closed' => 'bg-gray-400']], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <h3 class="font-bold text-brand-navy mt-6 mb-4">By Type</h3>
        <?php echo $__env->make('partials.bar-list', ['items' => collect($byType)->mapWithKeys(fn ($t) => [$t['label'] => $t['total']])->all()], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>
</div>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm mb-8 overflow-x-auto">
    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
        <h3 class="font-bold text-brand-navy">Barangays</h3>
        <a href="<?php echo e(route('superadmin.barangays.create')); ?>" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-4 py-2 rounded-lg text-sm">Add Barangay</a>
    </div>
    <table class="min-w-full text-sm">
        <thead>
            <tr class="text-left text-xs font-bold text-gray-500 uppercase">
                <th class="px-6 py-3">Barangay</th><th class="px-6 py-3">Code</th><th class="px-6 py-3">Residents</th><th class="px-6 py-3">Admins</th><th class="px-6 py-3">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $overview; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr class="border-t border-gray-100">
                    <td class="px-6 py-3 font-medium"><?php echo e($b->name); ?><span class="block text-xs text-gray-500"><?php echo e($b->municipality); ?>, <?php echo e($b->province); ?></span></td>
                    <td class="px-6 py-3"><?php echo e($b->code); ?></td>
                    <td class="px-6 py-3"><?php echo e($b->residents_count); ?></td>
                    <td class="px-6 py-3"><?php echo e($b->admins_count); ?></td>
                    <td class="px-6 py-3"><span class="px-2 py-1 rounded-full text-xs font-bold <?php echo e($b->isActive() ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-600'); ?>"><?php echo e(ucfirst($b->status)); ?></span></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="5" class="px-6 py-8 text-center text-gray-500">No barangays yet. Add your first barangay to get started.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
        <h3 class="font-bold text-brand-navy">Recent Activity</h3>
        <a href="<?php echo e(route('superadmin.activity-logs.index')); ?>" class="text-sm text-brand-teal font-bold">View all</a>
    </div>
    <table class="min-w-full text-sm">
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $recentLogs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr class="border-t border-gray-100 first:border-t-0">
                    <td class="px-6 py-3 text-gray-500 whitespace-nowrap"><?php echo e($log->created_at->format('M d, H:i')); ?></td>
                    <td class="px-6 py-3"><?php echo e($log->description); ?></td>
                    <td class="px-6 py-3 text-gray-500"><?php echo e($log->user?->name ?? 'System'); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td class="px-6 py-8 text-center text-gray-500">No activity recorded yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.superadmin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\superadmin\dashboard.blade.php ENDPATH**/ ?>