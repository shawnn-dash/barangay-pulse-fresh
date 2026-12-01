<?php $__env->startSection('title', 'Add Resident'); ?>

<?php $__env->startSection('content'); ?>
<div class="mb-6">
    <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Residents / Add Resident</div>
    <h2 class="text-2xl font-extrabold text-brand-navy">Add Resident</h2>
    <p class="text-xs text-gray-500 mt-0.5">Register a resident in person, for example someone without a phone or email access.</p>
</div>
<form method="POST" action="<?php echo e(route('admin.residents.store')); ?>" class="bg-surface-card p-8 rounded-2xl border border-gray-100 shadow-sm max-w-3xl">
    <?php echo csrf_field(); ?>
    <?php echo $__env->make('admin.residents._form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/admin/residents/create.blade.php ENDPATH**/ ?>