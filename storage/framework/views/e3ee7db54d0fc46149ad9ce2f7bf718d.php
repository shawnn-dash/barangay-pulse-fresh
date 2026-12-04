<?php $__env->startSection('title', $record->exists ? 'Edit Project' : 'Add Project'); ?>

<?php $__env->startSection('content'); ?>
<?php
    $input = 'w-full bg-gray-50 border border-gray-200 text-xs font-medium text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal';
    $val = fn (string $key, $default = null) => old($key, $record->{$key} ?? $default);
?>
<div class="mb-6">
    <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Infrastructure / <?php echo e($record->exists ? 'Edit' : 'Add'); ?></div>
    <h2 class="text-2xl font-extrabold text-brand-navy"><?php echo e($record->exists ? 'Edit Project' : 'Add Project'); ?></h2>
    <?php if($record->exists): ?><p class="text-xs text-gray-500 mt-0.5">Phase and progress change through progress updates on the project page.</p><?php endif; ?>
</div>

<form method="POST" action="<?php echo e($action); ?>" enctype="multipart/form-data" class="bg-surface-card p-8 rounded-2xl border border-gray-100 shadow-sm max-w-3xl space-y-5">
    <?php echo csrf_field(); ?>
    <?php if($record->exists): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>

    <div>
        <label for="title" class="block text-xs font-bold text-brand-navy mb-1">Project Name <span class="text-red-600">*</span></label>
        <input type="text" name="title" id="title" value="<?php echo e($val('title')); ?>" required maxlength="255" class="<?php echo e($input); ?>">
        <?php $__errorArgs = ['title'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="category" class="block text-xs font-bold text-brand-navy mb-1">Category <span class="text-red-600">*</span></label>
            <select name="category" id="category" required class="<?php echo e($input); ?>">
                <option value="">Select a category</option>
                <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c); ?>" <?php if($val('category') === $c): echo 'selected'; endif; ?>><?php echo e($c); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php $__errorArgs = ['category'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div>
            <label for="location" class="block text-xs font-bold text-brand-navy mb-1">Location <span class="text-red-600">*</span></label>
            <input type="text" name="location" id="location" value="<?php echo e($val('location')); ?>" required maxlength="255" class="<?php echo e($input); ?>">
            <?php $__errorArgs = ['location'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div>
            <label for="budget" class="block text-xs font-bold text-brand-navy mb-1">Budget (₱)</label>
            <input type="number" name="budget" id="budget" min="0" step="0.01" value="<?php echo e($val('budget')); ?>" class="<?php echo e($input); ?>">
            <?php $__errorArgs = ['budget'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div>
            <label for="fund_source" class="block text-xs font-bold text-brand-navy mb-1">Fund source</label>
            <input type="text" name="fund_source" id="fund_source" value="<?php echo e($val('fund_source')); ?>" maxlength="255" placeholder="e.g. Barangay development fund" class="<?php echo e($input); ?>">
            <?php $__errorArgs = ['fund_source'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div>
            <label for="start_date" class="block text-xs font-bold text-brand-navy mb-1">Start date</label>
            <input type="date" name="start_date" id="start_date" value="<?php echo e(old('start_date', $record->start_date?->format('Y-m-d'))); ?>" class="<?php echo e($input); ?>">
            <?php $__errorArgs = ['start_date'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div>
            <label for="target_date" class="block text-xs font-bold text-brand-navy mb-1">Target completion date</label>
            <input type="date" name="target_date" id="target_date" value="<?php echo e(old('target_date', $record->target_date?->format('Y-m-d'))); ?>" class="<?php echo e($input); ?>">
            <?php $__errorArgs = ['target_date'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
    </div>

    <?php if (! ($record->exists)): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="phase" class="block text-xs font-bold text-brand-navy mb-1">Starting phase <span class="text-red-600">*</span></label>
                <select name="phase" id="phase" required class="<?php echo e($input); ?>">
                    <option value="planned" <?php if(old('phase', 'planned') === 'planned'): echo 'selected'; endif; ?>>Planned</option>
                    <option value="ongoing" <?php if(old('phase') === 'ongoing'): echo 'selected'; endif; ?>>Ongoing</option>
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
                <label for="progress" class="block text-xs font-bold text-brand-navy mb-1">Progress so far (%)</label>
                <input type="number" name="progress" id="progress" min="0" max="99" value="<?php echo e(old('progress', 0)); ?>" class="<?php echo e($input); ?>">
                <?php $__errorArgs = ['progress'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
        </div>
    <?php endif; ?>

    <div>
        <label for="description" class="block text-xs font-bold text-brand-navy mb-1">Description <span class="text-red-600">*</span></label>
        <textarea name="description" id="description" rows="6" required minlength="10" maxlength="5000" class="<?php echo e($input); ?>"><?php echo e($val('description')); ?></textarea>
        <?php $__errorArgs = ['description'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    <div>
        <label for="banner" class="block text-xs font-bold text-brand-navy mb-1">Project Photo (optional)</label>
        <input type="file" name="banner" id="banner" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-gray-600">
        <p class="text-[11px] text-gray-400 mt-1">JPG, PNG or WebP, up to 2 MB.<?php if($record->hasBanner()): ?> A photo is already attached; choosing a new one replaces it.<?php endif; ?></p>
        <?php $__errorArgs = ['banner'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    <div class="flex flex-wrap justify-end gap-3 pt-4 border-t border-gray-100">
        <a href="<?php echo e(route('admin.infrastructure.index')); ?>" class="px-6 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 font-bold text-xs text-gray-700 transition text-center">Cancel</a>
        <button type="submit" name="action" value="draft" class="px-6 py-2.5 rounded-xl border border-gray-200 hover:bg-gray-50 font-bold text-xs text-brand-navy transition"><?php echo e($record->exists ? 'Save Changes' : 'Save as Draft'); ?></button>
        <?php if(! $record->exists || $record->isDraft()): ?>
            <button type="submit" name="action" value="publish" class="px-6 py-2.5 rounded-xl bg-brand-teal hover:bg-brand-tealHover font-bold text-xs text-white shadow-sm transition">Publish</button>
        <?php endif; ?>
    </div>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\infrastructure\form.blade.php ENDPATH**/ ?>