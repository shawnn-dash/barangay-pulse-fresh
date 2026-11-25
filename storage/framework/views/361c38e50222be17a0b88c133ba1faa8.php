<?php $__env->startSection('title', 'Residents'); ?>

<?php $__env->startSection('content'); ?>
<h2 class="text-2xl font-bold text-brand-navy mb-1">Residents</h2>
<p class="text-sm text-gray-500 mb-6">Platform-wide list of resident and Youth/SK accounts. Per-barangay verification is managed by each Barangay Admin.</p>

<form method="GET" class="flex flex-wrap gap-3 mb-6">
    <input type="text" name="q" value="<?php echo e(request('q')); ?>" placeholder="Search name or email…" class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm w-72">
    <select name="barangay" class="px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm">
        <option value="">All barangays</option>
        <option value="none" <?php if(request('barangay') === 'none'): echo 'selected'; endif; ?>>Not assigned</option>
        <?php $__currentLoopData = $barangays; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($b->id); ?>" <?php if((string) request('barangay') === (string) $b->id): echo 'selected'; endif; ?>><?php echo e($b->name); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <select name="role" class="px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm">
        <option value="">All types</option>
        <option value="resident" <?php if(request('role') === 'resident'): echo 'selected'; endif; ?>>Resident</option>
        <option value="youth" <?php if(request('role') === 'youth'): echo 'selected'; endif; ?>>Youth / SK</option>
    </select>
    <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2 rounded-lg text-sm">Filter</button>
</form>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead>
            <tr class="text-left text-xs font-bold text-gray-500 uppercase">
                <th class="px-6 py-3">Resident</th><th class="px-6 py-3">Barangay &amp; Type</th><th class="px-6 py-3">Status</th><th class="px-6 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $residents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr class="border-t border-gray-100 align-top">
                    <td class="px-6 py-3 font-medium"><?php echo e($r->name); ?><span class="block text-xs text-gray-500"><?php echo e($r->email); ?></span></td>
                    <td class="px-6 py-3">
                        <form method="POST" action="<?php echo e(route('superadmin.residents.update', $r)); ?>" class="flex flex-wrap items-center gap-2">
                            <?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?>
                            <select name="barangay_id" class="px-2 py-1.5 rounded-lg border border-gray-200 bg-white text-xs" aria-label="Barangay">
                                <?php if(! $r->barangay_id): ?><option value="">Not assigned</option><?php endif; ?>
                                <?php $__currentLoopData = $barangays; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php if($b->status === 'active' || $b->id === $r->barangay_id): ?>
                                        <option value="<?php echo e($b->id); ?>" <?php if((int) $r->barangay_id === (int) $b->id): echo 'selected'; endif; ?>><?php echo e($b->name); ?></option>
                                    <?php endif; ?>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                            <select name="role" class="px-2 py-1.5 rounded-lg border border-gray-200 bg-white text-xs" aria-label="Account type">
                                <option value="resident" <?php if($r->role === 'resident'): echo 'selected'; endif; ?>>Resident</option>
                                <option value="youth" <?php if($r->role === 'youth'): echo 'selected'; endif; ?>>Youth / SK</option>
                            </select>
                            <button type="submit" class="text-brand-teal font-bold text-xs">Save</button>
                        </form>
                    </td>
                    <td class="px-6 py-3">
                        <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo e($r->is_active ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-600'); ?>"><?php echo e($r->is_active ? 'Active' : 'Deactivated'); ?></span>
                        <?php if (! ($r->barangay_id)): ?><span class="block text-xs text-amber-700 mt-1">No barangay</span><?php endif; ?>
                    </td>
                    <td class="px-6 py-3 text-right">
                        <form method="POST" action="<?php echo e(route('superadmin.residents.status', $r)); ?>" onsubmit="return confirm('<?php echo e($r->is_active ? 'Deactivate this account?' : 'Activate this account?'); ?>')">
                            <?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?>
                            <button type="submit" class="font-bold <?php echo e($r->is_active ? 'text-red-600' : 'text-green-700'); ?>"><?php echo e($r->is_active ? 'Deactivate' : 'Activate'); ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="4" class="px-6 py-10 text-center text-gray-500">No residents found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<div class="mt-4"><?php echo e($residents->links()); ?></div>
<?php $__errorArgs = ['barangay_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-sm text-red-700 mt-4"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
<?php $__errorArgs = ['role'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-sm text-red-700 mt-4"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.superadmin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse-withauth\resources\views/superadmin/residents/index.blade.php ENDPATH**/ ?>