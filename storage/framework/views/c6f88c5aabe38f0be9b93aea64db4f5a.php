<div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Type of Incident</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($record->incident_type); ?></p></div>
    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Date &amp; Time of Incident</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($record->incident_date->format('F j, Y')); ?><?php if($record->incident_time): ?>, <?php echo e(\Illuminate\Support\Carbon::createFromFormat('H:i', $record->incident_time)->format('g:i A')); ?><?php endif; ?></p></div>
    <div class="md:col-span-2"><p class="text-[10px] font-bold text-gray-400 uppercase">Location</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($record->location); ?></p></div>
    <div class="md:col-span-2"><p class="text-[10px] font-bold text-gray-400 uppercase">What Happened</p><p class="text-gray-700 text-sm mt-0.5 leading-relaxed"><?php echo nl2br(e($record->description)); ?></p></div>
    <?php if($record->respondent_name): ?><div><p class="text-[10px] font-bold text-gray-400 uppercase">Person Complained Of</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($record->respondent_name); ?></p></div><?php endif; ?>
    <?php if($record->respondent_address): ?><div><p class="text-[10px] font-bold text-gray-400 uppercase">Their Address</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($record->respondent_address); ?></p></div><?php endif; ?>
    <?php if($record->witnesses): ?><div class="md:col-span-2"><p class="text-[10px] font-bold text-gray-400 uppercase">Witnesses</p><p class="text-gray-700 text-sm mt-0.5"><?php echo nl2br(e($record->witnesses)); ?></p></div><?php endif; ?>
    <?php if($record->hearing_at): ?>
        <div class="md:col-span-2 p-3 rounded-xl bg-blue-50 border border-blue-100"><p class="text-[10px] font-bold text-blue-700 uppercase">Hearing / Mediation Scheduled</p><p class="font-bold text-blue-900 text-sm mt-0.5"><?php echo e($record->hearing_at->format('F j, Y \a\t g:i A')); ?></p></div>
    <?php endif; ?>
    <?php if($audience === 'admin' && $record->internal_notes): ?>
        <div class="md:col-span-2 p-3 rounded-xl bg-amber-50 border border-amber-100"><p class="text-[10px] font-bold text-amber-700 uppercase">Private notes (not visible to the resident)</p><p class="text-amber-900 text-sm mt-0.5"><?php echo nl2br(e($record->internal_notes)); ?></p></div>
    <?php endif; ?>
</div>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\transactions\details\blotter.blade.php ENDPATH**/ ?>