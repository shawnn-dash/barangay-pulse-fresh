<?php
    $badge = match ($resident->verification_status) {
        'verified' => 'bg-green-100 text-green-800',
        'needs_correction' => 'bg-red-100 text-red-800',
        default => 'bg-amber-100 text-amber-800',
    };
?>
<?php if($resident->is_active): ?>
    <span class="<?php echo e($badge); ?> px-3 py-1 rounded-full text-[10px] font-bold uppercase"><?php echo e($resident->verificationLabel()); ?></span>
<?php else: ?>
    <span class="bg-gray-200 text-gray-700 px-3 py-1 rounded-full text-[10px] font-bold uppercase">Deactivated</span>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\residents\_badge.blade.php ENDPATH**/ ?>