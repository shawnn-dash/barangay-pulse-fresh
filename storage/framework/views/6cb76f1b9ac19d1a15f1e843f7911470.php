
<?php $keep = $keep ?? []; ?>
<div class="flex flex-wrap gap-2 mb-4">
    <a href="<?php echo e(route("admin.{$name}.index", array_filter($keep + ['q' => $term]))); ?>" class="px-4 py-1.5 rounded-full text-xs font-bold <?php echo e($status === '' ? 'bg-brand-teal text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'); ?>">All (<?php echo e($counts->sum()); ?>)</a>
    <?php $__currentLoopData = ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <a href="<?php echo e(route("admin.{$name}.index", array_filter($keep + ['status' => $key, 'q' => $term]))); ?>" class="px-4 py-1.5 rounded-full text-xs font-bold <?php echo e($status === $key ? 'bg-brand-teal text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'); ?>"><?php echo e($label); ?> (<?php echo e($counts[$key] ?? 0); ?>)</a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\content\_chips.blade.php ENDPATH**/ ?>