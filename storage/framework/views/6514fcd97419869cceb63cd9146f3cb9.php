<?php
    $input = 'w-full bg-gray-50 border border-gray-200 text-xs font-medium text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal';
    $val = fn (string $key, $default = null) => old($key, $record?->{$key} ?? $default);
?>
<?php if (! ($record)): ?><input type="hidden" name="service_type" value="<?php echo e($type); ?>"><?php endif; ?>

<div class="flex items-center gap-3 pb-4 mb-2 border-b border-gray-100">
    <div class="w-12 h-12 bg-teal-50 rounded-xl flex items-center justify-center text-2xl"><?php echo e($config['icon'] ?? '📄'); ?></div>
    <div>
        <h3 class="font-bold text-brand-navy"><?php echo e($config['label'] ?? 'Service Request'); ?></h3>
        <p class="text-[11px] text-gray-500"><?php echo e($config['description'] ?? ''); ?></p>
    </div>
</div>

<div class="space-y-4">
    <div>
        <label for="purpose" class="block text-xs font-bold text-brand-navy mb-1">Purpose <span class="text-red-600">*</span></label>
        <input type="text" name="purpose" id="purpose" list="purposes" value="<?php echo e($val('purpose')); ?>" required maxlength="255" class="<?php echo e($input); ?>">
        <datalist id="purposes"><?php $__currentLoopData = ($config['purposes'] ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($p); ?>"><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></datalist>
        <?php $__errorArgs = ['purpose'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    <?php if($config['copies'] ?? false): ?>
        <div>
            <label for="copies" class="block text-xs font-bold text-brand-navy mb-1">Number of copies <span class="text-red-600">*</span></label>
            <input type="number" name="copies" id="copies" min="1" max="5" value="<?php echo e($val('copies', 1)); ?>" required class="<?php echo e($input); ?>">
            <?php $__errorArgs = ['copies'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
    <?php endif; ?>

    <?php if($config['income'] ?? false): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="household_members" class="block text-xs font-bold text-brand-navy mb-1">Household members</label>
                <input type="number" name="household_members" id="household_members" min="1" max="50" value="<?php echo e($val('household_members')); ?>" class="<?php echo e($input); ?>">
                <?php $__errorArgs = ['household_members'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div>
                <label for="monthly_income" class="block text-xs font-bold text-brand-navy mb-1">Monthly household income (₱)</label>
                <input type="number" name="monthly_income" id="monthly_income" min="0" step="0.01" value="<?php echo e($val('monthly_income')); ?>" class="<?php echo e($input); ?>">
                <?php $__errorArgs = ['monthly_income'];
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
        <label for="details" class="block text-xs font-bold text-brand-navy mb-1"><?php echo e($config['details_label'] ?? 'Details'); ?><?php if($config['details_required'] ?? false): ?> <span class="text-red-600">*</span><?php endif; ?></label>
        <textarea name="details" id="details" rows="4" maxlength="1000" <?php if($config['details_required'] ?? false): echo 'required'; endif; ?> class="<?php echo e($input); ?>"><?php echo e($val('details')); ?></textarea>
        <?php $__errorArgs = ['details'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
</div>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\transactions\forms\service.blade.php ENDPATH**/ ?>