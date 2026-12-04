<?php
    $styles = [
        'pending' => 'bg-yellow-100 text-yellow-800',
        'accepted' => 'bg-blue-100 text-blue-800',
        'completed' => 'bg-green-100 text-green-800',
        'declined' => 'bg-red-100 text-red-700',
        'cancelled' => 'bg-gray-100 text-gray-600',
    ];
?>
<span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-bold whitespace-nowrap <?php echo e($styles[$status] ?? 'bg-gray-100 text-gray-600'); ?>"><?php echo e(ucfirst($status)); ?></span>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/admin/coordination/_status.blade.php ENDPATH**/ ?>