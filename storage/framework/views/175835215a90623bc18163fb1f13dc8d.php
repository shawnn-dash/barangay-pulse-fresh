<?php $__env->startSection('code', '500'); ?>
<?php $__env->startSection('title', 'Something went wrong'); ?>
<?php $__env->startSection('message', "An unexpected error happened on our side. Nothing you entered was lost on purpose - please try again in a moment."); ?>

<?php echo $__env->make('errors.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\errors\500.blade.php ENDPATH**/ ?>