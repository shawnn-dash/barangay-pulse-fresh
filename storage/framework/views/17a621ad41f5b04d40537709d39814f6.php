<?php $__env->startSection('title', 'Resident Record'); ?>

<?php $__env->startSection('content'); ?>
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Residents / <?php echo e($resident->name); ?></div>
        <h2 class="text-2xl font-extrabold text-brand-navy">Resident Record</h2>
    </div>
    <div class="flex gap-3">
        <a href="<?php echo e(route('admin.residents.index')); ?>" class="bg-surface-card border border-gray-200 hover:bg-gray-50 text-brand-navy font-bold px-4 py-2 rounded-xl text-xs transition">&larr; Back to Residents</a>
        <a href="<?php echo e(route('admin.residents.edit', $resident)); ?>" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-4 py-2 rounded-xl text-xs shadow-sm transition">Edit Record</a>
    </div>
</div>

<?php if(session('temp_password')): ?>
    <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm" role="alert">
        <p class="font-bold">Temporary password (shown only once)</p>
        <p class="mt-1 font-mono text-base select-all"><?php echo e(session('temp_password')); ?></p>
        <p class="text-xs mt-2">Give this to <?php echo e($resident->name); ?> privately. They will be asked to choose a new password the first time they sign in.</p>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="xl:col-span-2 bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-6">
        <div class="flex items-center gap-4 border-b border-gray-100 pb-4">
            <div class="w-14 h-14 rounded-full bg-brand-teal text-white flex items-center justify-center font-bold text-xl"><?php echo e($resident->initial()); ?></div>
            <div>
                <h3 class="font-extrabold text-brand-navy text-lg"><?php echo e($resident->name); ?></h3>
                <p class="text-xs text-gray-500"><?php echo e($resident->roleLabel()); ?></p>
            </div>
            <div class="ml-auto"><?php echo $__env->make('admin.residents._badge', ['resident' => $resident], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
            <div><p class="text-[10px] font-bold text-gray-400 uppercase">Email Address</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($resident->email); ?></p></div>
            <div><p class="text-[10px] font-bold text-gray-400 uppercase">Contact Number</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($resident->phone ?: '—'); ?></p></div>
            <div><p class="text-[10px] font-bold text-gray-400 uppercase">Home Address</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($resident->address ?: '—'); ?></p></div>
            <div><p class="text-[10px] font-bold text-gray-400 uppercase">Purok</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($resident->purok ?: '—'); ?></p></div>
            <div><p class="text-[10px] font-bold text-gray-400 uppercase">Birth Date</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($resident->birthdate?->format('F j, Y') ?: '—'); ?></p></div>
            <div><p class="text-[10px] font-bold text-gray-400 uppercase">Registered</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($resident->created_at->format('F j, Y')); ?></p></div>
        </div>

        <div class="border-t border-gray-100 pt-4 text-xs space-y-2">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Verification</p>
            <?php if($resident->isVerified()): ?>
                <p class="text-gray-600">Verified <?php if($resident->verified_at): ?> on <?php echo e($resident->verified_at->format('F j, Y')); ?><?php endif; ?> <?php if($resident->verifier): ?> by <strong><?php echo e($resident->verifier->name); ?></strong><?php endif; ?>.</p>
            <?php elseif($resident->verification_status === 'needs_correction'): ?>
                <p class="text-gray-600">Correction requested <?php if($resident->verifier): ?> by <strong><?php echo e($resident->verifier->name); ?></strong><?php endif; ?>: <em><?php echo e($resident->verification_note); ?></em></p>
                <p class="text-gray-400">Waiting for the resident to update their details.</p>
            <?php else: ?>
                <p class="text-gray-600">Waiting for review.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-4">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Verification Actions</h3>

            <?php if (! ($resident->isVerified())): ?>
                <form method="POST" action="<?php echo e(route('admin.residents.verify', $resident)); ?>">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="w-full bg-brand-teal hover:bg-brand-tealHover text-white font-bold py-2.5 rounded-xl text-xs shadow-sm transition">Verify Resident</button>
                </form>
            <?php endif; ?>

            <form method="POST" action="<?php echo e(route('admin.residents.correction', $resident)); ?>" class="space-y-2">
                <?php echo csrf_field(); ?>
                <label for="note" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Request a correction</label>
                <textarea name="note" id="note" rows="3" maxlength="255" placeholder="What does the resident need to fix?" class="w-full bg-gray-50 border border-gray-200 text-xs text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal"><?php echo e(old('note')); ?></textarea>
                <?php $__errorArgs = ['note'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                <button type="submit" class="w-full border border-gray-200 text-gray-700 hover:bg-gray-50 font-bold py-2 rounded-xl text-xs transition">Request Correction</button>
            </form>
        </div>

        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-3">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Account</h3>
            <p class="text-[11px] text-gray-500">Deactivating archives the account: the resident can no longer sign in, but their records are kept.</p>
            <form method="POST" action="<?php echo e(route('admin.residents.status', $resident)); ?>" onsubmit="return confirm('<?php echo e($resident->is_active ? 'Deactivate this resident account?' : 'Activate this resident account?'); ?>')">
                <?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?>
                <?php if($resident->is_active): ?>
                    <button type="submit" class="w-full border border-red-200 text-red-600 hover:bg-red-50 font-bold py-2 rounded-xl text-xs transition">Deactivate Account</button>
                <?php else: ?>
                    <button type="submit" class="w-full border border-green-200 text-green-700 hover:bg-green-50 font-bold py-2 rounded-xl text-xs transition">Activate Account</button>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\residents\show.blade.php ENDPATH**/ ?>