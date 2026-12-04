<div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Service</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($record->service_type); ?></p></div>
    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Preferred Schedule</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($record->preferred_date->format('F j, Y')); ?> · <?php echo e($record->preferredTimeLabel()); ?></p></div>
    <?php if($record->concern): ?><div class="md:col-span-2"><p class="text-[10px] font-bold text-gray-400 uppercase">Health Concern / Notes</p><p class="text-gray-700 text-sm mt-0.5 leading-relaxed"><?php echo nl2br(e($record->concern)); ?></p></div><?php endif; ?>
    <?php if($record->scheduled_date): ?>
        <div class="md:col-span-2 p-3 rounded-xl bg-green-50 border border-green-100"><p class="text-[10px] font-bold text-green-700 uppercase">Confirmed Appointment</p><p class="font-bold text-green-900 text-sm mt-0.5"><?php echo e($record->scheduled_date->format('l, F j, Y')); ?><?php if($record->scheduled_time): ?> at <?php echo e(\Illuminate\Support\Carbon::createFromFormat('H:i', $record->scheduled_time)->format('g:i A')); ?><?php endif; ?></p></div>
    <?php endif; ?>
</div>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\transactions\details\health.blade.php ENDPATH**/ ?>