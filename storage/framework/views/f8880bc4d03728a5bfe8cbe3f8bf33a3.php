<?php $__env->startSection('title', $title); ?>
<?php $__env->startSection('header', $title); ?>
<?php $__env->startSection('sub-header', 'Barangay: ' . (auth()->user()->barangay->name ?? '')); ?>
<?php $__env->startSection('breadcrumb', 'BarangayPulse / Services / New ' . $title); ?>

<?php $__env->startSection('content'); ?>
<div class="max-w-3xl">
    <a href="<?php echo e(route('resident.services')); ?>" class="text-xs font-bold text-brand-teal">&larr; Back to Services</a>
    <form method="POST" action="<?php echo e($action); ?>" enctype="multipart/form-data" class="bg-surface-card p-8 rounded-2xl border border-gray-100 shadow-sm mt-4" data-auth-form>
        <?php echo csrf_field(); ?>
        <?php echo $__env->make($formView, array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="flex justify-end gap-3 pt-6 mt-6 border-t border-gray-100">
            <a href="<?php echo e(route('resident.services')); ?>" class="px-6 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 font-bold text-xs text-gray-700 transition text-center">Cancel</a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-teal hover:bg-brand-tealHover font-bold text-xs text-white shadow-sm transition">Submit</button>
        </div>
    </form>
</div>
<?php echo $__env->make('auth.partials.form-scripts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\resident\transactions\create.blade.php ENDPATH**/ ?>