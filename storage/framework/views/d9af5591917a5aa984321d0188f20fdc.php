<?php $__env->startSection('title', 'Barangays'); ?>

<?php $__env->startSection('content'); ?>
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <h2 class="text-2xl font-bold text-brand-navy">Barangays</h2>
    <a href="<?php echo e(route('superadmin.barangays.create')); ?>" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-4 py-2 rounded-lg text-sm">Add Barangay</a>
</div>

<form method="GET" class="flex flex-wrap gap-3 mb-6">
    <input type="text" name="q" value="<?php echo e(request('q')); ?>" placeholder="Search name, code, municipality…" class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm w-72">
    <select name="status" class="px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm">
        <option value="">All statuses</option>
        <option value="active" <?php if(request('status') === 'active'): echo 'selected'; endif; ?>>Active</option>
        <option value="inactive" <?php if(request('status') === 'inactive'): echo 'selected'; endif; ?>>Inactive</option>
    </select>
    <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2 rounded-lg text-sm">Filter</button>
</form>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead>
            <tr class="text-left text-xs font-bold text-gray-500 uppercase">
                <th class="px-6 py-3">Barangay</th><th class="px-6 py-3">Code</th><th class="px-6 py-3">Residents</th><th class="px-6 py-3">Admins</th><th class="px-6 py-3">Status</th><th class="px-6 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $barangays; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr class="border-t border-gray-100">
                    <td class="px-6 py-3 font-medium"><?php echo e($b->name); ?><span class="block text-xs text-gray-500"><?php echo e($b->municipality); ?>, <?php echo e($b->province); ?></span></td>
                    <td class="px-6 py-3"><?php echo e($b->code); ?></td>
                    <td class="px-6 py-3"><?php echo e($b->residents_count); ?></td>
                    <td class="px-6 py-3"><?php echo e($b->admins_count); ?></td>
                    <td class="px-6 py-3"><span class="px-2 py-1 rounded-full text-xs font-bold <?php echo e($b->isActive() ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-600'); ?>"><?php echo e(ucfirst($b->status)); ?></span></td>
                    <td class="px-6 py-3">
                        <div class="flex items-center justify-end gap-3">
                            <a href="<?php echo e(route('superadmin.barangays.edit', $b)); ?>" class="text-brand-teal font-bold">Edit</a>
                            <form method="POST" action="<?php echo e(route('superadmin.barangays.status', $b)); ?>" onsubmit="return confirm('<?php echo e($b->isActive() ? 'Deactivate this barangay? Its admins and residents will no longer be able to use the system.' : 'Activate this barangay?'); ?>')">
                                <?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?>
                                <button type="submit" class="font-bold <?php echo e($b->isActive() ? 'text-red-600' : 'text-green-700'); ?>"><?php echo e($b->isActive() ? 'Deactivate' : 'Activate'); ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="6" class="px-6 py-10 text-center text-gray-500">No barangays found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<div class="mt-4"><?php echo e($barangays->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.superadmin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse-withauth\resources\views/superadmin/barangays/index.blade.php ENDPATH**/ ?>