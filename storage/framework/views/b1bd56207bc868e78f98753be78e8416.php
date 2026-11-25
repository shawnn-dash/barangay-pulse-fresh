<?php
    $input = 'w-full px-4 py-2.5 rounded-lg border border-gray-200 bg-gray-50 text-sm focus:ring-2 focus:ring-brand-teal focus:border-transparent outline-none';
    $fields = [
        ['name', 'Barangay Name', 'text', true],
        ['code', 'Barangay Code (e.g. SUK-001)', 'text', true],
        ['municipality', 'Municipality / City', 'text', true],
        ['province', 'Province', 'text', true],
        ['address', 'Address', 'text', false],
        ['contact_number', 'Contact Number', 'text', false],
        ['contact_email', 'Contact Email', 'email', false],
    ];
?>
<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <?php $__currentLoopData = $fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$field, $label, $type, $required]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="<?php echo e(in_array($field, ['address']) ? 'md:col-span-2' : ''); ?>">
            <label for="<?php echo e($field); ?>" class="block text-xs font-bold text-brand-navy mb-1"><?php echo e($label); ?><?php if($required): ?> <span class="text-red-600">*</span><?php endif; ?></label>
            <input type="<?php echo e($type); ?>" name="<?php echo e($field); ?>" id="<?php echo e($field); ?>" value="<?php echo e(old($field, $barangay->{$field})); ?>" <?php if($required): echo 'required'; endif; ?> class="<?php echo e($input); ?>">
            <?php $__errorArgs = [$field];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<div class="flex items-center gap-3 mt-8">
    <button type="submit" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-5 py-2.5 rounded-lg text-sm"><?php echo e($barangay->exists ? 'Save Changes' : 'Create Barangay'); ?></button>
    <a href="<?php echo e(route('superadmin.barangays.index')); ?>" class="text-sm font-bold text-gray-500">Cancel</a>
</div>
<?php /**PATH C:\xampp\htdocs\barangay-pulse-withauth\resources\views/superadmin/barangays/_form.blade.php ENDPATH**/ ?>