<?php $__env->startSection('title', 'Admin Edit Profile'); ?>

<?php $__env->startSection('content'); ?>
<div class="flex justify-between items-center mb-6">
    <div>
        <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / My Profile / Edit Profile</div>
        <h2 class="text-2xl font-extrabold text-brand-navy">Edit Administrator Profile</h2>
        <p class="text-xs text-gray-500 mt-0.5">Keep your administrative credentials and contact details up-to-date.</p>
    </div>
    <a href="<?php echo e(route('admin.profile')); ?>" class="bg-surface-card border border-gray-200 hover:bg-gray-50 text-brand-navy font-bold px-4 py-2 rounded-xl text-xs transition">&larr; Back to Profile</a>
</div>

<div class="max-w-3xl space-y-6">
    <?php echo $__env->make('partials.profile-forms', [
        'user' => $user,
        'updateRoute' => route('admin.profile.update'),
        'passwordRoute' => route('admin.profile.password'),
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/admin/edit-profile.blade.php ENDPATH**/ ?>