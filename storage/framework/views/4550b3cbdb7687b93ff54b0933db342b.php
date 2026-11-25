<?php
    $input = 'w-full px-4 py-2.5 rounded-lg border border-gray-200 bg-gray-50 text-sm focus:ring-2 focus:ring-brand-teal focus:border-transparent outline-none';
    $editing = $admin->exists;
?>
<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div>
        <label for="name" class="block text-xs font-bold text-brand-navy mb-1">Full Name <span class="text-red-600">*</span></label>
        <input type="text" name="name" id="name" value="<?php echo e(old('name', $admin->name)); ?>" required class="<?php echo e($input); ?>">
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
        <input type="email" name="email" id="email" value="<?php echo e(old('email', $admin->email)); ?>" required autocomplete="off" class="<?php echo e($input); ?>">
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
        <label for="phone" class="block text-xs font-bold text-brand-navy mb-1">Mobile Number</label>
        <input type="text" name="phone" id="phone" value="<?php echo e(old('phone', $admin->phone)); ?>" class="<?php echo e($input); ?>">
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
        <label for="barangay_id" class="block text-xs font-bold text-brand-navy mb-1">Assigned Barangay <span class="text-red-600">*</span></label>
        <select name="barangay_id" id="barangay_id" required class="<?php echo e($input); ?>">
            <option value="">Select a barangay</option>
            <?php $__currentLoopData = $barangays; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($b->id); ?>" <?php if((string) old('barangay_id', $admin->barangay_id) === (string) $b->id): echo 'selected'; endif; ?>><?php echo e($b->name); ?> — <?php echo e($b->municipality); ?><?php if(isset($b->status) && $b->status !== 'active'): ?> (inactive)<?php endif; ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <?php $__errorArgs = ['barangay_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <?php if($barangays->isEmpty()): ?><p class="text-xs text-amber-700 mt-1">Create a barangay first.</p><?php endif; ?>
    </div>
    <div>
        <label for="password" class="block text-xs font-bold text-brand-navy mb-1"><?php echo e($editing ? 'Reset Password (optional)' : 'Initial Password'); ?><?php if (! ($editing)): ?> <span class="text-red-600">*</span><?php endif; ?></label>
        <input type="password" name="password" id="password" autocomplete="new-password" <?php if(! $editing): echo 'required'; endif; ?> class="<?php echo e($input); ?>">
        <p class="text-[11px] text-gray-400 mt-1">At least 12 characters, with letters and numbers. Share it with the admin privately.</p>
        <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div>
        <label for="password_confirmation" class="block text-xs font-bold text-brand-navy mb-1">Confirm Password</label>
        <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password" class="<?php echo e($input); ?>">
    </div>
</div>
<div class="flex items-center gap-3 mt-8">
    <button type="submit" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-5 py-2.5 rounded-lg text-sm"><?php echo e($editing ? 'Save Changes' : 'Create Barangay Admin'); ?></button>
    <a href="<?php echo e(route('superadmin.admins.index')); ?>" class="text-sm font-bold text-gray-500">Cancel</a>
</div>
<?php /**PATH C:\xampp\htdocs\barangay-pulse-withauth\resources\views/superadmin/admins/_form.blade.php ENDPATH**/ ?>