<?php $__env->startSection('title', 'My Profile'); ?>

<?php $__env->startSection('content'); ?>
<div class="mb-6">
    <h2 class="text-2xl font-bold text-brand-navy">My Profile</h2>
    <p class="text-sm text-gray-500"><?php echo e($user->roleLabel()); ?> · <?php echo e($user->email); ?></p>
</div>
<div class="max-w-3xl space-y-6">
    <?php echo $__env->make('partials.profile-forms', [
        'user' => $user,
        'updateRoute' => route('superadmin.profile.update'),
        'passwordRoute' => route('superadmin.profile.password'),
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.superadmin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\superadmin\profile.blade.php ENDPATH**/ ?>