<?php $pct = max(0, min(100, (int) $progress)); ?>
<div class="flex items-center gap-2">
    <div class="flex-1 h-2 bg-gray-100 rounded-full overflow-hidden"><div class="h-full bg-teal-500 rounded-full" style="width: <?php echo e($pct); ?>%"></div></div>
    <span class="text-[11px] font-bold text-gray-600 w-9 text-right"><?php echo e($pct); ?>%</span>
</div>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/partials/progress-bar.blade.php ENDPATH**/ ?>