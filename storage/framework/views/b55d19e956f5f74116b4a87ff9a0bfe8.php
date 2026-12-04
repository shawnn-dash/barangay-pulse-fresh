<?php
    $badgeClass = match ($status) {
        'approved', 'completed', 'resolved', 'attended' => 'bg-green-50 border-green-200 text-green-700',
        'under_review', 'in_progress', 'scheduled', 'rescheduled', 'registered' => 'bg-blue-50 border-blue-200 text-blue-700',
        'rejected', 'dismissed' => 'bg-red-50 border-red-200 text-red-700',
        'cancelled', 'absent' => 'bg-gray-100 border-gray-200 text-gray-600',
        default => 'bg-yellow-50 border-yellow-200 text-yellow-700',
    };
?>
<span class="<?php echo e($badgeClass); ?> border px-3 py-1 rounded-full text-xs font-bold"><?php echo e(ucwords(str_replace('_', ' ', $status))); ?></span>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\transactions\_badge.blade.php ENDPATH**/ ?>