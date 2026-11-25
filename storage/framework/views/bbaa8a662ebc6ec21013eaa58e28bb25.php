<?php $__env->startSection('title', 'Edit Barangay'); ?>

<?php $__env->startSection('content'); ?>
<h2 class="text-2xl font-bold text-brand-navy mb-6">Edit Barangay</h2>
<form method="POST" action="<?php echo e(route('superadmin.barangays.update', $barangay)); ?>" class="bg-white p-8 rounded-2xl border border-gray-100 shadow-sm max-w-3xl">
    <?php echo csrf_field(); ?>
    <?php echo method_field('PUT'); ?>
    <?php echo $__env->make('superadmin.barangays._form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.superadmin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse-withauth\resources\views/superadmin/barangays/edit.blade.php ENDPATH**/ ?>