<?php
    $input = 'w-full bg-gray-50 border border-gray-200 text-xs font-medium text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal';
    $editing = $resident->exists;
?>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label for="name" class="block text-xs font-bold text-brand-navy mb-1">Full Name <span class="text-red-600">*</span></label>
        <input type="text" name="name" id="name" value="<?php echo e(old('name', $resident->name)); ?>" required class="<?php echo e($input); ?>">
        <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div>
        <label for="email" class="block text-xs font-bold text-brand-navy mb-1">Email Address <span class="text-red-600">*</span></label>
        <input type="email" name="email" id="email" value="<?php echo e(old('email', $resident->email)); ?>" required autocomplete="off" class="<?php echo e($input); ?>">
        <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div>
        <label for="phone" class="block text-xs font-bold text-brand-navy mb-1">Contact Number <span class="text-red-600">*</span></label>
        <input type="text" name="phone" id="phone" value="<?php echo e(old('phone', $resident->phone)); ?>" required class="<?php echo e($input); ?>">
        <?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div>
        <label for="birthdate" class="block text-xs font-bold text-brand-navy mb-1">Birth Date</label>
        <input type="date" name="birthdate" id="birthdate" value="<?php echo e(old('birthdate', $resident->birthdate?->format('Y-m-d'))); ?>" class="<?php echo e($input); ?>">
        <?php $__errorArgs = ['birthdate'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div class="md:col-span-2">
        <label for="address" class="block text-xs font-bold text-brand-navy mb-1">Home Address</label>
        <input type="text" name="address" id="address" value="<?php echo e(old('address', $resident->address)); ?>" class="<?php echo e($input); ?>">
        <?php $__errorArgs = ['address'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div>
        <label for="purok" class="block text-xs font-bold text-brand-navy mb-1">Purok</label>
        <input type="text" name="purok" id="purok" value="<?php echo e(old('purok', $resident->purok)); ?>" placeholder="e.g. Purok 5" class="<?php echo e($input); ?>">
        <?php $__errorArgs = ['purok'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div>
        <label for="role" class="block text-xs font-bold text-brand-navy mb-1">Account Type <span class="text-red-600">*</span></label>
        <select name="role" id="role" class="<?php echo e($input); ?>">
            <option value="resident" <?php if(old('role', $resident->role ?: 'resident') === 'resident'): echo 'selected'; endif; ?>>Resident</option>
            <option value="youth" <?php if(old('role', $resident->role) === 'youth'): echo 'selected'; endif; ?>>Youth / SK Member</option>
        </select>
        <?php $__errorArgs = ['role'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
</div>
<?php if (! ($editing)): ?>
    <p class="text-[11px] text-gray-500 mt-4">A temporary password is generated for the resident and shown to you once after saving. They must change it the first time they sign in. The account is created as <strong>verified</strong>, in your barangay.</p>
<?php endif; ?>
<div class="flex justify-end gap-3 pt-6 mt-6 border-t border-gray-100">
    <a href="<?php echo e($editing ? route('admin.residents.show', $resident) : route('admin.residents.index')); ?>" class="px-6 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 font-bold text-xs text-gray-700 transition text-center">Cancel</a>
    <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-teal hover:bg-brand-tealHover font-bold text-xs text-white shadow-sm transition"><?php echo e($editing ? 'Save Changes' : 'Create Resident'); ?></button>
</div>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\residents\_form.blade.php ENDPATH**/ ?>