<?php
    $phaseClass = match ($phase) {
        'ongoing' => 'bg-blue-50 border-blue-200 text-blue-700',
        'completed' => 'bg-green-50 border-green-200 text-green-700',
        'on_hold' => 'bg-amber-50 border-amber-200 text-amber-700',
        'cancelled' => 'bg-red-50 border-red-200 text-red-700',
        default => 'bg-gray-100 border-gray-200 text-gray-600',
    };
?>
<span class="<?php echo e($phaseClass); ?> border px-3 py-1 rounded-full text-[10px] font-extrabold uppercase"><?php echo e(str_replace('_', ' ', $phase)); ?></span>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/partials/project-phase.blade.php ENDPATH**/ ?>