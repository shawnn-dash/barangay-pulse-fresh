<?php $__env->startSection('title', $record->title); ?>

<?php $__env->startSection('content'); ?>
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Infrastructure / <?php echo e($record->title); ?></div>
        <h2 class="text-2xl font-extrabold text-brand-navy"><?php echo e($record->title); ?></h2>
    </div>
    <div class="flex items-center gap-3">
        <?php if (! ($record->isArchived())): ?><a href="<?php echo e(route('admin.infrastructure.edit', $record->id)); ?>" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-4 py-2 rounded-xl text-xs shadow-sm transition">Edit details</a><?php endif; ?>
        <a href="<?php echo e(route('admin.infrastructure.index')); ?>" class="bg-surface-card border border-gray-200 hover:bg-gray-50 text-brand-navy font-bold px-4 py-2 rounded-xl text-xs transition">&larr; All projects</a>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="xl:col-span-2 space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-5">
            <?php if($record->hasBanner()): ?><img src="<?php echo e($record->bannerUrl()); ?>" alt="" class="w-full max-h-64 object-cover rounded-xl"><?php endif; ?>
            <div class="flex flex-wrap items-center gap-2"><?php echo $__env->make('partials.project-phase', ['phase' => $record->phase], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?> <?php echo $__env->make('admin.content._publication-badge', ['record' => $record], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?> <span class="text-[11px] text-gray-400"><?php echo e($record->category); ?></span></div>
            <?php echo $__env->make('partials.progress-bar', ['progress' => $record->progress], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 text-xs">
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">Location</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($record->location); ?></p></div>
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">Budget</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($record->budget !== null ? '₱'.number_format((float) $record->budget, 2) : '—'); ?></p></div>
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">Fund source</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($record->fund_source ?: '—'); ?></p></div>
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">Timeline</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($record->start_date?->format('M j, Y') ?? '—'); ?> to <?php echo e($record->target_date?->format('M j, Y') ?? '—'); ?><?php if($record->completed_on): ?> <span class="text-green-700">(done <?php echo e($record->completed_on->format('M j, Y')); ?>)</span><?php endif; ?></p></div>
            </div>
            <div><p class="text-[10px] font-bold text-gray-400 uppercase">Description</p><p class="text-gray-700 text-sm mt-0.5 leading-relaxed"><?php echo nl2br(e($record->description)); ?></p></div>
        </div>

        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider mb-4">Progress History</h3>
            <ol class="space-y-4">
                <?php $__empty_1 = true; $__currentLoopData = $record->updates; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <li class="flex gap-3"><span class="mt-1.5 w-2.5 h-2.5 rounded-full bg-brand-teal shrink-0"></span>
                        <div class="text-xs"><p class="font-bold text-brand-navy"><?php echo e($u->progress); ?>% · <?php echo e(ucwords(str_replace('_', ' ', $u->phase))); ?></p><p class="text-gray-600 mt-0.5"><?php echo e($u->note); ?></p><p class="text-[10px] text-gray-400 mt-0.5"><?php echo e($u->author?->name ?? 'Staff'); ?> · <?php echo e($u->created_at->format('M j, Y g:i A')); ?></p></div></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <li class="text-xs text-gray-400">No updates yet.</li>
                <?php endif; ?>
            </ol>
        </div>
    </div>

    <div class="space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-4">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Post a progress update</h3>
            <?php if($record->isFinal()): ?>
                <p class="text-xs text-gray-500">This project is <?php echo e(strtolower($record->phase)); ?>, so it is closed to further updates.</p>
            <?php else: ?>
                <form method="POST" action="<?php echo e(route('admin.infrastructure.updates', $record->id)); ?>" class="space-y-3">
                    <?php echo csrf_field(); ?>
                    <div>
                        <label for="u_phase" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Phase</label>
                        <select name="phase" id="u_phase" class="w-full bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl p-3 outline-none">
                            <?php $__currentLoopData = $allowedPhases; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($p); ?>" <?php if(old('phase', $record->phase) === $p): echo 'selected'; endif; ?>><?php echo e(ucwords(str_replace('_', ' ', $p))); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <?php $__errorArgs = ['phase'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                    <div>
                        <label for="u_progress" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Progress (%)</label>
                        <input type="number" name="progress" id="u_progress" min="0" max="100" value="<?php echo e(old('progress', $record->progress)); ?>" required class="w-full bg-gray-50 border border-gray-200 text-xs text-gray-700 rounded-xl p-3 outline-none">
                        <p class="text-[10px] text-gray-400 mt-1">Choosing "Completed" sets this to 100%.</p>
                        <?php $__errorArgs = ['progress'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                    <div>
                        <label for="u_note" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">What was done?</label>
                        <textarea name="note" id="u_note" rows="3" maxlength="1000" required class="w-full bg-gray-50 border border-gray-200 text-xs text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal"><?php echo e(old('note')); ?></textarea>
                        <?php $__errorArgs = ['note'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                    <button type="submit" class="w-full bg-brand-teal hover:bg-brand-tealHover text-white font-bold py-2.5 rounded-xl text-xs shadow-sm transition">Save Update</button>
                    <p class="text-[10px] text-gray-400">Residents see this only while the project is published.</p>
                </form>
            <?php endif; ?>
        </div>

        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-3">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Visibility</h3>
            <?php echo $__env->make('admin.content._row-actions', ['record' => $record, 'name' => $name], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\infrastructure\show.blade.php ENDPATH**/ ?>