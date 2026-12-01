<?php $__env->startSection('title', 'Participants'); ?>

<?php $__env->startSection('content'); ?>
<?php $total = $counts->sum(); $canRecord = $activity->hasStarted() && ! $activity->isCancelled(); ?>
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Activities &amp; Events / Participants</div>
        <h2 class="text-2xl font-extrabold text-brand-navy"><?php echo e($activity->title); ?></h2>
        <p class="text-xs text-gray-500 mt-0.5"><?php echo e($activity->starts_at->format('l, F j, Y g:i A')); ?> · <?php echo e($activity->venue); ?></p>
    </div>
    <a href="<?php echo e(route('admin.activities.index')); ?>" class="bg-surface-card border border-gray-200 hover:bg-gray-50 text-brand-navy font-bold px-4 py-2 rounded-xl text-xs transition">&larr; Back to events</a>
</div>

<?php if($activity->isCancelled()): ?>
    <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm"><strong>Cancelled:</strong> <?php echo e($activity->cancellation_reason); ?></div>
<?php elseif(! $activity->hasStarted()): ?>
    <div class="mb-6 p-4 rounded-xl bg-blue-50 border border-blue-100 text-blue-800 text-xs">Attendance can be recorded once the event has started.</div>
<?php endif; ?>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="xl:col-span-2 space-y-4">
        <div class="flex flex-wrap gap-2">
            <a href="<?php echo e(route('admin.activities.participants', $activity->id)); ?>" class="px-4 py-1.5 rounded-full text-xs font-bold <?php echo e($status === '' ? 'bg-brand-teal text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'); ?>">All (<?php echo e($total); ?>)</a>
            <?php $__currentLoopData = \App\Models\ActivityRegistration::STATUSES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route('admin.activities.participants', [$activity->id, 'status' => $s])); ?>" class="px-4 py-1.5 rounded-full text-xs font-bold <?php echo e($status === $s ? 'bg-brand-teal text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'); ?>"><?php echo e(ucfirst($s)); ?> (<?php echo e($counts[$s] ?? 0); ?>)</a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        <div class="bg-surface-card rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 text-[10px] font-bold text-gray-400 uppercase tracking-wider bg-gray-50">
                            <th class="px-6 py-3">Resident</th><th class="px-6 py-3">Reference</th><th class="px-6 py-3">Registered</th><th class="px-6 py-3">Status</th><th class="px-6 py-3 text-right">Attendance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 text-xs">
                        <?php $__empty_1 = true; $__currentLoopData = $registrations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td class="px-6 py-4"><p class="font-bold text-brand-navy"><?php echo e($r->user->name); ?></p><p class="text-[10px] text-gray-400"><?php echo e($r->user->phone ?: 'No phone'); ?><?php if($r->user->purok): ?> · <?php echo e($r->user->purok); ?><?php endif; ?> <?php if($r->user->isYouth()): ?> · Youth / SK <?php endif; ?></p></td>
                                <td class="px-6 py-4 text-gray-600"><?php echo e($r->reference_no); ?></td>
                                <td class="px-6 py-4 text-gray-500 whitespace-nowrap"><?php echo e($r->created_at->format('M j, g:i A')); ?></td>
                                <td class="px-6 py-4"><?php echo $__env->make('transactions._badge', ['status' => $r->status], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                                <td class="px-6 py-4">
                                    <?php if($canRecord && $r->status !== 'cancelled'): ?>
                                        <div class="flex justify-end gap-2">
                                            <?php $__currentLoopData = ['attended' => 'Present', 'absent' => 'Absent', 'registered' => 'Reset']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <?php if($r->status !== $value): ?>
                                                    <form method="POST" action="<?php echo e(route('admin.activities.attendance', [$activity->id, $r->id])); ?>"><?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?><input type="hidden" name="status" value="<?php echo e($value); ?>"><button type="submit" class="px-3 py-1 rounded-lg text-[11px] font-bold <?php echo e($value === 'attended' ? 'bg-green-50 text-green-700' : ($value === 'absent' ? 'bg-red-50 text-red-700' : 'bg-gray-100 text-gray-600')); ?>"><?php echo e($label); ?></button></form>
                                                <?php endif; ?>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-right text-gray-300">—</p>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="5" class="px-6 py-10 text-center text-gray-400">Nobody has registered yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-gray-100"><?php echo e($registrations->links()); ?></div>
        </div>
    </div>

    <div class="space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-2 text-xs">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider mb-2">Summary</h3>
            <p class="flex justify-between"><span class="text-gray-500">Places taken</span><span class="font-bold text-brand-navy"><?php echo e($activity->takenCount()); ?><?php if($activity->capacity): ?> / <?php echo e($activity->capacity); ?><?php endif; ?></span></p>
            <p class="flex justify-between"><span class="text-gray-500">Attended</span><span class="font-bold text-green-700"><?php echo e($counts['attended'] ?? 0); ?></span></p>
            <p class="flex justify-between"><span class="text-gray-500">Absent</span><span class="font-bold text-red-600"><?php echo e($counts['absent'] ?? 0); ?></span></p>
            <p class="flex justify-between"><span class="text-gray-500">Cancelled by residents</span><span class="font-bold text-gray-600"><?php echo e($counts['cancelled'] ?? 0); ?></span></p>
        </div>

        <?php if (! ($activity->isCancelled())): ?>
            <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-3">
                <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Cancel this event</h3>
                <p class="text-[11px] text-gray-500">Residents will see the reason. Registrations are kept for your records.</p>
                <form method="POST" action="<?php echo e(route('admin.activities.cancel', $activity->id)); ?>" class="space-y-2" onsubmit="return confirm('Cancel this event? This cannot be undone.')">
                    <?php echo csrf_field(); ?>
                    <textarea name="reason" rows="3" maxlength="255" required placeholder="Why is it cancelled?" class="w-full bg-gray-50 border border-gray-200 text-xs text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal"><?php echo e(old('reason')); ?></textarea>
                    <?php $__errorArgs = ['reason'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    <button type="submit" class="w-full border border-red-200 text-red-600 hover:bg-red-50 font-bold py-2 rounded-xl text-xs transition">Cancel Event</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/admin/activities/participants.blade.php ENDPATH**/ ?>