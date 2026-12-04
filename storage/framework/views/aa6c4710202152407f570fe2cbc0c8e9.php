<?php $__env->startSection('title', 'Announcements'); ?>

<?php $__env->startSection('content'); ?>
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Announcements</div>
        <h2 class="text-2xl font-extrabold text-brand-navy">Announcements</h2>
        <p class="text-xs text-gray-500 mt-0.5">Post news and advisories for the residents of <?php echo e(auth()->user()->barangay->name ?? 'your barangay'); ?>.</p>
    </div>
    <a href="<?php echo e(route('admin.announcements.create')); ?>" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-5 py-2.5 rounded-xl text-xs shadow-sm transition">+ Post Announcement</a>
</div>

<?php echo $__env->make('admin.content._chips', ['keep' => array_filter(['category' => $category])], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<form method="GET" action="<?php echo e(route('admin.announcements.index')); ?>" class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm mb-6 flex flex-wrap gap-3 items-center">
    <?php if($status !== ''): ?><input type="hidden" name="status" value="<?php echo e($status); ?>"><?php endif; ?>
    <input type="text" name="q" value="<?php echo e($term); ?>" placeholder="Search title or content..." class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-4 py-2.5 outline-none focus:ring-2 focus:ring-brand-teal w-72">
    <select name="category" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none">
        <option value="">All categories</option>
        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c); ?>" <?php if($category === $c): echo 'selected'; endif; ?>><?php echo e($c); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2.5 rounded-xl text-xs">Filter</button>
</form>

<div class="bg-surface-card rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-gray-100 text-[10px] font-bold text-gray-400 uppercase tracking-wider bg-gray-50">
                    <th class="px-6 py-3">Announcement</th><th class="px-6 py-3">Category</th><th class="px-6 py-3">Audience</th><th class="px-6 py-3">Status</th><th class="px-6 py-3">Date</th><th class="px-6 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 text-xs">
                <?php $__empty_1 = true; $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-gray-50/50 transition">
                        <td class="px-6 py-4 max-w-sm">
                            <p class="font-bold text-brand-navy truncate"><?php if($record->is_urgent): ?><span class="bg-red-100 text-red-700 text-[9px] font-extrabold px-2 py-0.5 rounded mr-1">URGENT</span><?php endif; ?><?php echo e($record->title); ?></p>
                            <p class="text-[10px] text-gray-400 truncate"><?php echo e($record->excerpt(90)); ?></p>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?php echo e($record->category); ?></td>
                        <td class="px-6 py-4 text-gray-600"><?php echo e($record->audience_purok ?? 'Everyone'); ?></td>
                        <td class="px-6 py-4"><?php echo $__env->make('admin.content._publication-badge', ['record' => $record], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                        <td class="px-6 py-4 text-gray-500 whitespace-nowrap"><?php echo e(($record->published_at ?? $record->created_at)->format('M j, Y')); ?></td>
                        <td class="px-6 py-4"><?php echo $__env->make('admin.content._row-actions', ['record' => $record, 'name' => $name], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="6" class="px-6 py-12 text-center text-gray-400">No announcements yet. Click "Post Announcement" to write the first one.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="px-6 py-4 border-t border-gray-100 text-xs text-gray-500"><p class="mb-3">Showing <?php echo e($records->count()); ?> of <?php echo e($records->total()); ?></p><?php echo e($records->links()); ?></div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\announcements\index.blade.php ENDPATH**/ ?>