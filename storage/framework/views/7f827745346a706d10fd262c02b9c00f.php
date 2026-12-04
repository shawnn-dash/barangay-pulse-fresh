<?php
    $input = 'w-full bg-gray-50 border border-gray-200 text-xs font-medium text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal';
    $val = fn (string $key, $default = null) => old($key, $record?->{$key} ?? $default);
?>
<div class="space-y-4">
    <div>
        <label for="service_type" class="block text-xs font-bold text-brand-navy mb-1">Service needed <span class="text-red-600">*</span></label>
        <select name="service_type" id="service_type" required class="<?php echo e($input); ?>">
            <option value="">Select a service</option>
            <?php $__currentLoopData = \App\Models\HealthAppointment::SERVICES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($s); ?>" <?php if($val('service_type') === $s): echo 'selected'; endif; ?>><?php echo e($s); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <?php $__errorArgs = ['service_type'];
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
            <label for="preferred_date" class="block text-xs font-bold text-brand-navy mb-1">Preferred date <span class="text-red-600">*</span></label>
            <input type="date" name="preferred_date" id="preferred_date" min="<?php echo e(now()->format('Y-m-d')); ?>" max="<?php echo e(now()->addDays(60)->format('Y-m-d')); ?>" value="<?php echo e(old('preferred_date', $record?->preferred_date?->format('Y-m-d'))); ?>" required class="<?php echo e($input); ?>">
            <?php $__errorArgs = ['preferred_date'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div>
            <label for="preferred_time" class="block text-xs font-bold text-brand-navy mb-1">Preferred time <span class="text-red-600">*</span></label>
            <select name="preferred_time" id="preferred_time" required class="<?php echo e($input); ?>">
                <?php $__currentLoopData = \App\Models\HealthAppointment::TIMES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($key); ?>" <?php if($val('preferred_time') === $key): echo 'selected'; endif; ?>><?php echo e($label); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php $__errorArgs = ['preferred_time'];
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
        <label for="concern" class="block text-xs font-bold text-brand-navy mb-1">Health concern / notes</label>
        <textarea name="concern" id="concern" rows="4" maxlength="1000" class="<?php echo e($input); ?>"><?php echo e($val('concern')); ?></textarea>
        <?php $__errorArgs = ['concern'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <p class="text-[11px] text-gray-500">The health center will confirm or reschedule your appointment. Check My Transactions for the final date and time.</p>
</div>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\transactions\forms\health.blade.php ENDPATH**/ ?>