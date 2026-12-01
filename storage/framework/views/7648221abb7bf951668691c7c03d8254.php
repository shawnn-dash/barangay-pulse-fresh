<?php
    $pubClass = match ($record->status) {
        'published' => 'bg-green-50 border-green-200 text-green-700',
        'archived' => 'bg-gray-100 border-gray-200 text-gray-600',
        default => 'bg-yellow-50 border-yellow-200 text-yellow-700',
    };
?>
<span class="<?php echo e($pubClass); ?> border px-3 py-1 rounded-full text-xs font-bold"><?php echo e($record->publicationLabel()); ?></span>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/admin/content/_publication-badge.blade.php ENDPATH**/ ?>