
<?php
    $input = 'w-full bg-gray-50 border border-gray-200 text-xs font-medium text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal';
    $isResident = $user->isResidentArea();
?>

<?php if($isResident && $user->verification_status === 'needs_correction'): ?>
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs" role="alert">
        <p class="font-bold">Your barangay asked you to correct your details</p>
        <p class="mt-1"><?php echo e($user->verification_note); ?></p>
        <p class="mt-1 text-red-700">Update the information below and save, and it will be sent back for verification.</p>
    </div>
<?php endif; ?>

<?php
    $photoPrefix = $user->isSuperAdmin() ? 'superadmin.profile.photo' : ($user->isAdmin() ? 'admin.profile.photo' : 'resident.profile.photo');
?>
<!-- Profile photo -->
<div class="bg-surface-card p-8 rounded-2xl border border-gray-100 shadow-sm space-y-4">
    <div class="flex items-center gap-4">
        <?php echo $__env->make('partials.avatar', ['user' => $user, 'class' => 'w-16 h-16 font-extrabold text-2xl shrink-0'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div>
            <h3 class="font-bold text-brand-navy text-sm">Profile photo</h3>
            <p class="text-[11px] text-gray-400">JPG, PNG or WebP, up to 2 MB. Without a photo, the first letter of your name is shown.</p>
        </div>
    </div>
    <form action="<?php echo e(route($photoPrefix)); ?>" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3" data-auth-form>
        <?php echo csrf_field(); ?>
        <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp" required class="text-xs text-gray-600 file:mr-3 file:rounded-xl file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-xs file:font-bold file:text-gray-700">
        <button type="submit" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold text-xs px-4 py-2.5 rounded-xl">Upload photo</button>
    </form>
    <?php $__errorArgs = ['photo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700" role="alert"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    <?php if($user->avatar_path): ?>
        <form action="<?php echo e(route($photoPrefix.'.destroy')); ?>" method="POST">
            <?php echo csrf_field(); ?>
            <?php echo method_field('DELETE'); ?>
            <button type="submit" class="text-xs font-bold text-red-700 hover:underline">Remove photo</button>
        </form>
    <?php endif; ?>
</div>

<!-- Personal information -->
<div class="bg-surface-card p-8 rounded-2xl border border-gray-100 shadow-sm space-y-6">
    <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
        <div class="w-10 h-10 bg-teal-50 text-brand-teal rounded-xl flex items-center justify-center font-bold">👤</div>
        <div>
            <h3 class="font-bold text-brand-navy text-sm">Personal information</h3>
            <p class="text-[11px] text-gray-400">Update your details here.</p>
        </div>
    </div>

    <form action="<?php echo e($updateRoute); ?>" method="POST" class="space-y-4" data-auth-form>
        <?php echo csrf_field(); ?>
        <?php echo method_field('PUT'); ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="name" class="block text-xs font-bold text-brand-navy mb-1">Full Name</label>
                <input type="text" name="name" id="name" value="<?php echo e(old('name', $user->name)); ?>" required class="<?php echo e($input); ?>">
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
                <label for="phone" class="block text-xs font-bold text-brand-navy mb-1">Contact Number</label>
                <input type="text" name="phone" id="phone" value="<?php echo e(old('phone', $user->phone)); ?>" <?php if($isResident): echo 'required'; endif; ?> class="<?php echo e($input); ?>">
                <?php $__errorArgs = ['phone'];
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
            <label for="email" class="block text-xs font-bold text-brand-navy mb-1">Email Address</label>
            <input type="email" name="email" id="email" value="<?php echo e(old('email', $user->email)); ?>" required autocomplete="email" class="<?php echo e($input); ?>">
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
            <label for="email_password" class="block text-xs font-bold text-brand-navy mb-1">Current password <span class="font-normal text-gray-400">(only needed if you change your email)</span></label>
            <input type="password" name="email_password" id="email_password" autocomplete="current-password" class="<?php echo e($input); ?>">
            <?php $__errorArgs = ['email_password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <?php if($isResident): ?>
            <div>
                <label for="address" class="block text-xs font-bold text-brand-navy mb-1">Home Address</label>
                <input type="text" name="address" id="address" value="<?php echo e(old('address', $user->address)); ?>" class="<?php echo e($input); ?>">
                <?php $__errorArgs = ['address'];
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
                    <label for="purok" class="block text-xs font-bold text-brand-navy mb-1">Purok</label>
                    <input type="text" name="purok" id="purok" value="<?php echo e(old('purok', $user->purok)); ?>" class="<?php echo e($input); ?>">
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
                    <label for="birthdate" class="block text-xs font-bold text-brand-navy mb-1">Birth Date</label>
                    <input type="date" name="birthdate" id="birthdate" value="<?php echo e(old('birthdate', $user->birthdate?->format('Y-m-d'))); ?>" class="<?php echo e($input); ?>">
                    <?php $__errorArgs = ['birthdate'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
            </div>
            <?php if($user->isVerified()): ?>
                <p class="text-[11px] text-gray-400">Your account is verified. If you change your name or birth date, your barangay will need to verify you again.</p>
            <?php endif; ?>
        <?php endif; ?>

        <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
            <a href="<?php echo e(url($user->areaPrefix().'/profile')); ?>" class="px-6 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 font-bold text-xs text-gray-700 transition text-center">Discard Changes</a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-teal hover:bg-brand-tealHover font-bold text-xs text-white shadow-sm transition">Save Profile</button>
        </div>
    </form>
</div>

<!-- Change password -->
<div id="password" class="bg-surface-card p-8 rounded-2xl border border-gray-100 shadow-sm space-y-6">
    <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
        <div class="w-10 h-10 bg-teal-50 text-brand-teal rounded-xl flex items-center justify-center font-bold">🔒</div>
        <div>
            <h3 class="font-bold text-brand-navy text-sm">Change password</h3>
            <p class="text-[11px] text-gray-400">At least <?php echo e($isResident ? 8 : 12); ?> characters, with letters and numbers.</p>
        </div>
    </div>

    <form action="<?php echo e($passwordRoute); ?>" method="POST" class="space-y-4" data-auth-form>
        <?php echo csrf_field(); ?>
        <?php echo method_field('PUT'); ?>
        <div>
            <div class="flex items-center justify-between mb-1"><label for="current_password" class="block text-xs font-bold text-brand-navy">Current password</label><button type="button" data-toggle-password="#current_password" aria-pressed="false" class="text-xs text-brand-teal font-bold">Show</button></div>
            <input type="password" name="current_password" id="current_password" autocomplete="current-password" required class="<?php echo e($input); ?>">
            <?php $__errorArgs = ['current_password'];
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
                <div class="flex items-center justify-between mb-1"><label for="new_password" class="block text-xs font-bold text-brand-navy">New password</label><button type="button" data-toggle-password="#new_password" aria-pressed="false" class="text-xs text-brand-teal font-bold">Show</button></div>
                <input type="password" name="password" id="new_password" autocomplete="new-password" required class="<?php echo e($input); ?>">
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
                <div class="flex items-center justify-between mb-1"><label for="new_password_confirmation" class="block text-xs font-bold text-brand-navy">Confirm new password</label><button type="button" data-toggle-password="#new_password_confirmation" aria-pressed="false" class="text-xs text-brand-teal font-bold">Show</button></div>
                <input type="password" name="password_confirmation" id="new_password_confirmation" autocomplete="new-password" required class="<?php echo e($input); ?>">
            </div>
        </div>
        <div class="flex justify-end pt-4 border-t border-gray-100">
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-navy hover:bg-slate-800 font-bold text-xs text-white shadow-sm transition">Update Password</button>
        </div>
    </form>
</div>
<?php echo $__env->make('auth.partials.form-scripts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/partials/profile-forms.blade.php ENDPATH**/ ?>