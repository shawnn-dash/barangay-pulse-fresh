<?php $__env->startSection('title', $title); ?>

<?php $__env->startSection('content'); ?>
<?php $next = $record->nextStatuses(); ?>
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / <?php echo e($title); ?> / <?php echo e($record->reference_no); ?></div>
        <h2 class="text-2xl font-extrabold text-brand-navy"><?php echo e($record->reference_no); ?></h2>
    </div>
    <a href="<?php echo e(route("admin.{$name}.index")); ?>" class="bg-surface-card border border-gray-200 hover:bg-gray-50 text-brand-navy font-bold px-4 py-2 rounded-xl text-xs transition">&larr; Back to list</a>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="xl:col-span-2 space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-100">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-full bg-brand-teal text-white flex items-center justify-center font-bold"><?php echo e($record->user->initial()); ?></div>
                    <div>
                        <p class="font-bold text-brand-navy text-sm"><?php echo e($record->user->name); ?></p>
                        <p class="text-[11px] text-gray-400"><?php echo e($record->user->phone ?: 'No phone'); ?> · <?php echo e($record->user->email); ?><?php if($record->user->purok): ?> · <?php echo e($record->user->purok); ?><?php endif; ?></p>
                        <a href="<?php echo e(route('admin.residents.show', $record->user_id)); ?>" class="text-[11px] font-bold text-brand-teal">View resident record</a>
                    </div>
                </div>
                <div class="text-right">
                    <?php echo $__env->make('transactions._badge', ['status' => $record->status], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <p class="text-[10px] text-gray-400 mt-1">Submitted <?php echo e($record->created_at->format('M j, Y g:i A')); ?></p>
                </div>
            </div>

            <?php echo $__env->make($detailsView, ['record' => $record, 'audience' => 'admin'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

            <?php if($record->admin_remarks): ?>
                <div class="p-4 rounded-xl bg-teal-50 border border-teal-100 text-xs">
                    <p class="text-[10px] font-bold text-brand-teal uppercase mb-1">Latest remarks sent to the resident</p>
                    <p class="text-gray-700"><?php echo nl2br(e($record->admin_remarks)); ?></p>
                </div>
            <?php endif; ?>
        </div>

        <?php echo $__env->make('transactions._timeline', ['record' => $record, 'audience' => 'admin'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <div>
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-4">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Process</h3>
            <?php if($next): ?>
                <form method="POST" action="<?php echo e(route("admin.{$name}.status", $record->id)); ?>" class="space-y-4" data-auth-form>
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('PATCH'); ?>
                    <div>
                        <label for="status" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Change status to</label>
                        <select name="status" id="status" required class="w-full bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl p-3 outline-none">
                            <?php $__currentLoopData = $next; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($s); ?>" <?php if(old('status') === $s): echo 'selected'; endif; ?>><?php echo e(ucwords(str_replace('_', ' ', $s))); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <?php $__errorArgs = ['status'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                    <div>
                        <label for="remarks" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Remarks for the resident</label>
                        <textarea name="remarks" id="remarks" rows="3" maxlength="1000" class="w-full bg-gray-50 border border-gray-200 text-xs text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal"><?php echo e(old('remarks')); ?></textarea>
                        <p class="text-[10px] text-gray-400 mt-1">Required when rejecting, dismissing or resolving.</p>
                        <?php $__errorArgs = ['remarks'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                    <?php if($extrasView): ?><?php echo $__env->make($extrasView, ['record' => $record], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php endif; ?>
                    <button type="submit" class="w-full bg-brand-teal hover:bg-brand-tealHover text-white font-bold py-2.5 rounded-xl text-xs shadow-sm transition">Update Status</button>
                </form>
            <?php else: ?>
                <p class="text-xs text-gray-500">This is a final status (<?php echo e($record->statusLabel()); ?>), so nothing more can be changed.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php echo $__env->make('auth.partials.form-scripts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\transactions\show.blade.php ENDPATH**/ ?>