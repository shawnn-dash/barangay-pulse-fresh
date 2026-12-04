<?php
    $input = 'w-full bg-gray-50 border border-gray-200 text-xs font-medium text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal';
    $val = fn (string $key, $default = null) => old($key, $record?->{$key} ?? $default);
?>
<div class="p-3 rounded-xl bg-amber-50 text-amber-800 text-xs mb-6">For emergencies call your barangay hall or the police directly. Reports are visible only to you and the officials of your barangay.</div>
<div class="space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="incident_type" class="block text-xs font-bold text-brand-navy mb-1">Type of incident <span class="text-red-600">*</span></label>
            <select name="incident_type" id="incident_type" required class="<?php echo e($input); ?>">
                <option value="">Select a type</option>
                <?php $__currentLoopData = \App\Models\BlotterReport::INCIDENT_TYPES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($t); ?>" <?php if($val('incident_type') === $t): echo 'selected'; endif; ?>><?php echo e($t); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php $__errorArgs = ['incident_type'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="incident_date" class="block text-xs font-bold text-brand-navy mb-1">Date <span class="text-red-600">*</span></label>
                <input type="date" name="incident_date" id="incident_date" max="<?php echo e(now()->format('Y-m-d')); ?>" value="<?php echo e(old('incident_date', $record?->incident_date?->format('Y-m-d'))); ?>" required class="<?php echo e($input); ?>">
                <?php $__errorArgs = ['incident_date'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div>
                <label for="incident_time" class="block text-xs font-bold text-brand-navy mb-1">Time</label>
                <input type="time" name="incident_time" id="incident_time" value="<?php echo e($val('incident_time')); ?>" class="<?php echo e($input); ?>">
                <?php $__errorArgs = ['incident_time'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
        </div>
    </div>
    <div>
        <label for="location" class="block text-xs font-bold text-brand-navy mb-1">Where did it happen? <span class="text-red-600">*</span></label>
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
        <label for="description" class="block text-xs font-bold text-brand-navy mb-1">What happened? <span class="text-red-600">*</span></label>
        <textarea name="description" id="description" rows="5" required minlength="20" maxlength="3000" class="<?php echo e($input); ?>"><?php echo e($val('description')); ?></textarea>
        <?php $__errorArgs = ['description'];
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
            <label for="respondent_name" class="block text-xs font-bold text-brand-navy mb-1">Person complained of (if known)</label>
            <input type="text" name="respondent_name" id="respondent_name" value="<?php echo e($val('respondent_name')); ?>" maxlength="255" class="<?php echo e($input); ?>">
            <?php $__errorArgs = ['respondent_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div>
            <label for="respondent_address" class="block text-xs font-bold text-brand-navy mb-1">Their address (if known)</label>
            <input type="text" name="respondent_address" id="respondent_address" value="<?php echo e($val('respondent_address')); ?>" maxlength="255" class="<?php echo e($input); ?>">
            <?php $__errorArgs = ['respondent_address'];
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
        <label for="witnesses" class="block text-xs font-bold text-brand-navy mb-1">Witnesses (names, if any)</label>
        <textarea name="witnesses" id="witnesses" rows="2" maxlength="500" class="<?php echo e($input); ?>"><?php echo e($val('witnesses')); ?></textarea>
        <?php $__errorArgs = ['witnesses'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
</div>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\transactions\forms\blotter.blade.php ENDPATH**/ ?>