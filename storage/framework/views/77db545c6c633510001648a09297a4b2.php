<?php $__env->startSection('title', 'Forgot Password'); ?>

<?php $__env->startSection('form'); ?>
<h2 class="text-3xl font-bold text-brand-navy mb-2">Forgot Password</h2>
<p class="text-gray-500 text-sm mb-8">Enter the email address of your account and we will send you a link to reset your password.</p>

<form action="<?php echo e(route('password.email')); ?>" method="POST" class="space-y-4" data-auth-form>
    <?php echo csrf_field(); ?>
    <?php if($errors->any()): ?><div class="p-3 rounded bg-red-50 text-red-700 text-sm" role="alert"><?php echo e($errors->first()); ?></div><?php endif; ?>
    <?php if(session('status')): ?><div class="p-3 rounded bg-green-50 text-green-700 text-sm" role="status"><?php echo e(session('status')); ?></div><?php endif; ?>

    <div>
        <label for="email" class="block text-sm font-bold text-brand-navy mb-2">Email Address</label>
        <input type="email" id="email" name="email" value="<?php echo e(old('email')); ?>" autocomplete="email" autofocus required
            class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-gray-50 text-gray-800 focus:bg-white focus:ring-2 focus:ring-brand-teal focus:border-transparent transition-all">
    </div>

    <button type="submit" class="w-full bg-brand-teal text-white font-bold py-3 rounded-xl text-xs">Send Reset Link</button>
</form>

<p class="text-center mt-8 text-sm font-medium text-gray-500">
    Remembered it?
    <a href="/" class="text-brand-navy font-bold hover:text-brand-teal transition-colors">RESIDENT LOGIN</a>
    <span class="mx-1">·</span>
    <a href="/admin/login" class="text-brand-navy font-bold hover:text-brand-teal transition-colors">ADMIN LOGIN</a>
</p>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth-card', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/auth/forgot-password.blade.php ENDPATH**/ ?>