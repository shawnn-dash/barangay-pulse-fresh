<?php $__env->startSection('title', 'Infrastructure Projects'); ?>

<?php $__env->startSection('content'); ?>
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Infrastructure</div>
        <h2 class="text-2xl font-extrabold text-brand-navy">Infrastructure Projects</h2>
        <p class="text-xs text-gray-500 mt-0.5">Track barangay projects and keep residents informed of their progress.</p>
    </div>
    <a href="<?php echo e(route('admin.infrastructure.create')); ?>" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-5 py-2.5 rounded-xl text-xs shadow-sm transition">+ Add Project</a>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-surface-card p-5 rounded-2xl border border-gray-100 shadow-sm"><p class="text-[10px] font-bold text-gray-400 uppercase">Total Projects</p><p class="text-3xl font-extrabold text-brand-navy mt-1"><?php echo e($metrics['total']); ?></p></div>
    <div class="bg-surface-card p-5 rounded-2xl border border-gray-100 shadow-sm"><p class="text-[10px] font-bold text-gray-400 uppercase">Ongoing</p><p class="text-3xl font-extrabold text-blue-600 mt-1"><?php echo e($metrics['ongoing']); ?></p></div>
    <div class="bg-surface-card p-5 rounded-2xl border border-gray-100 shadow-sm"><p class="text-[10px] font-bold text-gray-400 uppercase">Completed</p><p class="text-3xl font-extrabold text-green-600 mt-1"><?php echo e($metrics['completed']); ?></p></div>
    <div class="bg-surface-card p-5 rounded-2xl border border-gray-100 shadow-sm"><p class="text-[10px] font-bold text-gray-400 uppercase">Total Budget</p><p class="text-2xl font-extrabold text-brand-navy mt-2">₱<?php echo e(number_format((float) $metrics['budget'], 2)); ?></p></div>
</div>

<?php echo $__env->make('admin.content._chips', ['keep' => array_filter(['phase' => $phase, 'category' => $category])], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<form method="GET" action="<?php echo e(route('admin.infrastructure.index')); ?>" class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm mb-6 flex flex-wrap gap-3 items-center">
    <?php if($status !== ''): ?><input type="hidden" name="status" value="<?php echo e($status); ?>"><?php endif; ?>
    <input type="text" name="q" value="<?php echo e($term); ?>" placeholder="Search project or location..." class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-4 py-2.5 outline-none focus:ring-2 focus:ring-brand-teal w-64">
    <select name="phase" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none">
        <option value="">All phases</option>
        <?php $__currentLoopData = $phases; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($p); ?>" <?php if($phase === $p): echo 'selected'; endif; ?>><?php echo e(ucwords(str_replace('_', ' ', $p))); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <select name="category" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none">
        <option value="">All categories</option>
        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c); ?>" <?php if($category === $c): echo 'selected'; endif; ?>><?php echo e($c); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2.5 rounded-xl text-xs">Filter</button>
</form>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="xl:col-span-2 bg-surface-card rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 text-[10px] font-bold text-gray-400 uppercase tracking-wider bg-gray-50">
                        <th class="px-5 py-3">Project</th><th class="px-5 py-3">Location &amp; Budget</th><th class="px-5 py-3 w-40">Progress</th><th class="px-5 py-3">Timeline</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 text-xs">
                    <?php $__empty_1 = true; $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="px-5 py-4 max-w-[14rem]"><a href="<?php echo e(route('admin.infrastructure.show', $record->id)); ?>" class="font-bold text-brand-navy hover:underline"><?php echo e($record->title); ?></a><p class="text-[10px] text-gray-400"><?php echo e($record->category); ?> · <?php echo e($record->updates_count); ?> update(s)</p></td>
                            <td class="px-5 py-4 text-gray-600"><p><?php echo e($record->location); ?></p><p class="text-[10px] text-gray-400"><?php echo e($record->budget !== null ? '₱'.number_format((float) $record->budget, 2) : 'No budget set'); ?></p></td>
                            <td class="px-5 py-4"><?php echo $__env->make('partials.progress-bar', ['progress' => $record->progress], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                            <td class="px-5 py-4 text-gray-600 whitespace-nowrap"><?php echo e($record->start_date?->format('M j, Y') ?? '—'); ?><span class="block text-[10px] <?php echo e($record->isOverdue() ? 'text-red-600 font-bold' : 'text-gray-400'); ?>">to <?php echo e($record->target_date?->format('M j, Y') ?? '—'); ?><?php if($record->isOverdue()): ?> · overdue <?php endif; ?></span></td>
                            <td class="px-5 py-4 space-y-1"><?php echo $__env->make('partials.project-phase', ['phase' => $record->phase], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><div><?php echo $__env->make('admin.content._publication-badge', ['record' => $record], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div></td>
                            <td class="px-5 py-4"><div class="flex flex-col items-end gap-1"><?php echo $__env->make('admin.content._row-actions', ['record' => $record, 'name' => $name], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><a href="<?php echo e(route('admin.infrastructure.show', $record->id)); ?>" class="text-[11px] font-bold text-brand-navy hover:underline">Open &amp; post update</a></div></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="6" class="px-6 py-12 text-center text-gray-400">No projects yet. Click "Add Project" to record the first one.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4 border-t border-gray-100 text-xs text-gray-500"><p class="mb-3">Showing <?php echo e($records->count()); ?> of <?php echo e($records->total()); ?></p><?php echo e($records->links()); ?></div>
    </div>

    <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-4 h-fit">
        <div class="flex justify-between items-center"><h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Infrastructure Reports</h3><a href="<?php echo e(route('admin.reports.index')); ?>" class="text-[11px] font-bold text-brand-teal">View all</a></div>
        <p class="text-[11px] text-gray-500">Open resident reports about roads, drainage, lights and water.</p>
        <?php $__empty_1 = true; $__currentLoopData = $infraReports; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $report): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <a href="<?php echo e(route('admin.reports.show', $report->id)); ?>" class="block p-3 rounded-xl bg-gray-50 hover:bg-gray-100 transition">
                <p class="font-bold text-brand-navy text-xs"><?php echo e($report->title); ?></p>
                <p class="text-[10px] text-gray-400"><?php echo e($report->category); ?> · <?php echo e($report->location); ?></p>
            </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="text-xs text-gray-400">No open infrastructure reports.</p>
        <?php endif; ?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\infrastructure\index.blade.php ENDPATH**/ ?>