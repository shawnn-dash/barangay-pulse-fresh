<?php $__env->startSection('title', 'Activities & Events'); ?>

<?php $__env->startSection('content'); ?>
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Activities &amp; Events</div>
        <h2 class="text-2xl font-extrabold text-brand-navy">Activities &amp; Events</h2>
        <p class="text-xs text-gray-500 mt-0.5">Create events, open registration and record attendance.</p>
    </div>
    <a href="<?php echo e(route('admin.activities.create')); ?>" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-5 py-2.5 rounded-xl text-xs shadow-sm transition">+ Add Event</a>
</div>

<?php echo $__env->make('admin.content._chips', ['keep' => array_filter(['category' => $category, 'when' => $when])], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<form method="GET" action="<?php echo e(route('admin.activities.index')); ?>" class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm mb-6 flex flex-wrap gap-3 items-center">
    <?php if($status !== ''): ?><input type="hidden" name="status" value="<?php echo e($status); ?>"><?php endif; ?>
    <input type="text" name="q" value="<?php echo e($term); ?>" placeholder="Search event or venue..." class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-4 py-2.5 outline-none focus:ring-2 focus:ring-brand-teal w-64">
    <select name="category" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none">
        <option value="">All types</option>
        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c); ?>" <?php if($category === $c): echo 'selected'; endif; ?>><?php echo e($c); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <select name="when" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none">
        <option value="">Any date</option>
        <option value="upcoming" <?php if($when === 'upcoming'): echo 'selected'; endif; ?>>Upcoming</option>
        <option value="past" <?php if($when === 'past'): echo 'selected'; endif; ?>>Past</option>
    </select>
    <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2.5 rounded-xl text-xs">Filter</button>
</form>

<div class="bg-surface-card rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-gray-100 text-[10px] font-bold text-gray-400 uppercase tracking-wider bg-gray-50">
                    <th class="px-6 py-3">Event</th><th class="px-6 py-3">When</th><th class="px-6 py-3">Venue</th><th class="px-6 py-3">Participants</th><th class="px-6 py-3">Status</th><th class="px-6 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 text-xs">
                <?php $__empty_1 = true; $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="hover:bg-gray-50/50 transition">
                        <td class="px-6 py-4 max-w-xs">
                            <p class="font-bold text-brand-navy truncate"><?php echo e($record->title); ?></p>
                            <p class="text-[10px] text-gray-400"><?php echo e($record->category); ?><?php if($record->participation === 'youth'): ?> · Youth / SK only <?php endif; ?></p>
                        </td>
                        <td class="px-6 py-4 text-gray-600 whitespace-nowrap"><?php echo e($record->starts_at->format('M j, Y')); ?><span class="block text-[10px] text-gray-400"><?php echo e($record->starts_at->format('g:i A')); ?><?php if($record->ends_at): ?> – <?php echo e($record->ends_at->format('g:i A')); ?><?php endif; ?></span></td>
                        <td class="px-6 py-4 text-gray-600"><?php echo e($record->venue); ?></td>
                        <td class="px-6 py-4 text-gray-600"><?php echo e($record->taken_count); ?><?php if($record->capacity): ?> / <?php echo e($record->capacity); ?><?php endif; ?></td>
                        <td class="px-6 py-4 space-y-1">
                            <?php echo $__env->make('admin.content._publication-badge', ['record' => $record], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            <?php if($record->isCancelled()): ?><span class="block bg-red-50 border border-red-200 text-red-700 px-3 py-1 rounded-full text-xs font-bold w-fit">Cancelled</span><?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex flex-col items-end gap-1">
                                <?php echo $__env->make('admin.content._row-actions', ['record' => $record, 'name' => $name], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                <a href="<?php echo e(route('admin.activities.participants', $record->id)); ?>" class="text-[11px] font-bold text-brand-navy hover:underline">Participants &amp; attendance</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="6" class="px-6 py-12 text-center text-gray-400">No events yet. Click "Add Event" to create the first one.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="px-6 py-4 border-t border-gray-100 text-xs text-gray-500"><p class="mb-3">Showing <?php echo e($records->count()); ?> of <?php echo e($records->total()); ?></p><?php echo e($records->links()); ?></div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\activities\index.blade.php ENDPATH**/ ?>