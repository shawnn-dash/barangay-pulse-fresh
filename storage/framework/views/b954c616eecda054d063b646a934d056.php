<?php $__env->startSection('title', $record->exists ? 'Edit Event' : 'Add Event'); ?>

<?php $__env->startSection('content'); ?>
<?php
    $input = 'w-full bg-gray-50 border border-gray-200 text-xs font-medium text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal';
    $val = fn (string $key, $default = null) => old($key, $record->{$key} ?? $default);
?>
<div class="mb-6">
    <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Activities &amp; Events / <?php echo e($record->exists ? 'Edit' : 'Add'); ?></div>
    <h2 class="text-2xl font-extrabold text-brand-navy"><?php echo e($record->exists ? 'Edit Event' : 'Add Event'); ?></h2>
    <p class="text-xs text-gray-500 mt-0.5">Set up a community activity for residents to join.</p>
</div>

<form method="POST" action="<?php echo e($action); ?>" enctype="multipart/form-data" class="bg-surface-card p-8 rounded-2xl border border-gray-100 shadow-sm max-w-3xl space-y-5">
    <?php echo csrf_field(); ?>
    <?php if($record->exists): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>

    <div>
        <label for="title" class="block text-xs font-bold text-brand-navy mb-1">Event Name <span class="text-red-600">*</span></label>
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
            <label for="category" class="block text-xs font-bold text-brand-navy mb-1">Event Type <span class="text-red-600">*</span></label>
            <select name="category" id="category" required class="<?php echo e($input); ?>">
                <option value="">Select a type</option>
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
            <label for="participation" class="block text-xs font-bold text-brand-navy mb-1">Participation <span class="text-red-600">*</span></label>
            <select name="participation" id="participation" required class="<?php echo e($input); ?>">
                <?php $__currentLoopData = $participation; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($key); ?>" <?php if($val('participation', 'open') === $key): echo 'selected'; endif; ?>><?php echo e($label); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php $__errorArgs = ['participation'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="start_date" class="block text-xs font-bold text-brand-navy mb-1">Start Date <span class="text-red-600">*</span></label>
            <input type="date" name="start_date" id="start_date" value="<?php echo e(old('start_date', $record->starts_at?->format('Y-m-d'))); ?>" required class="<?php echo e($input); ?>">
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
            <label for="start_time" class="block text-xs font-bold text-brand-navy mb-1">Start Time <span class="text-red-600">*</span></label>
            <input type="time" name="start_time" id="start_time" value="<?php echo e(old('start_time', $record->starts_at?->format('H:i'))); ?>" required class="<?php echo e($input); ?>">
            <?php $__errorArgs = ['start_time'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div>
            <label for="end_date" class="block text-xs font-bold text-brand-navy mb-1">End Date</label>
            <input type="date" name="end_date" id="end_date" value="<?php echo e(old('end_date', $record->ends_at?->format('Y-m-d'))); ?>" class="<?php echo e($input); ?>">
            <?php $__errorArgs = ['end_date'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div>
            <label for="end_time" class="block text-xs font-bold text-brand-navy mb-1">End Time</label>
            <input type="time" name="end_time" id="end_time" value="<?php echo e(old('end_time', $record->ends_at?->format('H:i'))); ?>" class="<?php echo e($input); ?>">
            <?php $__errorArgs = ['end_time'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="venue" class="block text-xs font-bold text-brand-navy mb-1">Venue <span class="text-red-600">*</span></label>
            <input type="text" name="venue" id="venue" value="<?php echo e($val('venue')); ?>" required maxlength="255" class="<?php echo e($input); ?>">
            <?php $__errorArgs = ['venue'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div>
            <label for="capacity" class="block text-xs font-bold text-brand-navy mb-1">Capacity (optional)</label>
            <input type="number" name="capacity" id="capacity" min="1" max="5000" value="<?php echo e($val('capacity')); ?>" placeholder="Leave empty for no limit" class="<?php echo e($input); ?>">
            <?php $__errorArgs = ['capacity'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
    </div>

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
        <label for="banner" class="block text-xs font-bold text-brand-navy mb-1">Event Banner (optional)</label>
        <input type="file" name="banner" id="banner" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-gray-600">
        <p class="text-[11px] text-gray-400 mt-1">JPG, PNG or WebP, up to 2 MB.<?php if($record->hasBanner()): ?> A banner is already attached; choosing a new one replaces it.<?php endif; ?></p>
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
        <a href="<?php echo e(route('admin.activities.index')); ?>" class="px-6 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 font-bold text-xs text-gray-700 transition text-center">Discard</a>
        <button type="submit" name="action" value="draft" class="px-6 py-2.5 rounded-xl border border-gray-200 hover:bg-gray-50 font-bold text-xs text-brand-navy transition"><?php echo e($record->exists ? 'Save Changes' : 'Save as Draft'); ?></button>
        <?php if(! $record->exists || $record->isDraft()): ?>
            <button type="submit" name="action" value="publish" class="px-6 py-2.5 rounded-xl bg-brand-teal hover:bg-brand-tealHover font-bold text-xs text-white shadow-sm transition"><?php echo e($record->exists ? 'Publish' : 'Create and Publish'); ?></button>
        <?php endif; ?>
    </div>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\activities\form.blade.php ENDPATH**/ ?>