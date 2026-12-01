<?php $__env->startSection('title', 'Reset Password'); ?>

<?php $__env->startSection('form'); ?>
<h2 class="text-3xl font-bold text-brand-navy mb-2">Reset Password</h2>
<p class="text-gray-500 text-sm mb-8">Choose a new password for your account.</p>

<form action="<?php echo e(route('password.update')); ?>" method="POST" class="space-y-4" data-auth-form>
    <?php echo csrf_field(); ?>
    <input type="hidden" name="token" value="<?php echo e($token); ?>">
    <?php if($errors->any()): ?><div class="p-3 rounded bg-red-50 text-red-700 text-sm" role="alert"><?php echo e($errors->first()); ?></div><?php endif; ?>

    <div>
        <label for="email" class="block text-sm font-bold text-brand-navy mb-2">Email Address</label>
        <input type="email" id="email" name="email" value="<?php echo e(old('email', $email)); ?>" autocomplete="username" required
            class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-gray-50 text-gray-800 focus:bg-white focus:ring-2 focus:ring-brand-teal focus:border-transparent transition-all">
    </div>

    <div>
        <div class="flex items-center justify-between mb-2"><label for="password" class="block text-sm font-bold text-brand-navy">New Password</label><button type="button" data-toggle-password="#password" aria-pressed="false" class="text-xs text-brand-teal font-bold">Show</button></div>
        <input type="password" id="password" name="password" autocomplete="new-password" autofocus required
            class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-gray-50 text-gray-800 focus:bg-white focus:ring-2 focus:ring-brand-teal focus:border-transparent transition-all">
        <p class="text-[11px] text-gray-400 mt-1">At least 8 characters with letters and numbers (12 for administrators).</p>
    </div>

    <div>
        <div class="flex items-center justify-between mb-2"><label for="password_confirmation" class="block text-sm font-bold text-brand-navy">Confirm Password</label><button type="button" data-toggle-password="#password_confirmation" aria-pressed="false" class="text-xs text-brand-teal font-bold">Show</button></div>
        <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required
            class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-gray-50 text-gray-800 focus:bg-white focus:ring-2 focus:ring-brand-teal focus:border-transparent transition-all">
    </div>

    <button type="submit" class="w-full bg-brand-teal text-white font-bold py-3 rounded-xl text-xs">Reset Password</button>
</form>

<p class="text-center mt-8 text-sm font-medium text-gray-500">
    <a href="<?php echo e(route('password.request')); ?>" class="text-brand-navy font-bold hover:text-brand-teal transition-colors">REQUEST A NEW LINK</a>
</p>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth-card', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/auth/reset-password.blade.php ENDPATH**/ ?>