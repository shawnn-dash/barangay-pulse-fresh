<?php $config = \App\Support\ServiceCatalog::get($record->service_type) ?? []; ?>
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Service</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($record->serviceLabel()); ?></p></div>
    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Purpose</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($record->purpose); ?></p></div>
    <?php if($config['copies'] ?? false): ?>
        <div><p class="text-[10px] font-bold text-gray-400 uppercase">Copies</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($record->copies); ?></p></div>
    <?php endif; ?>
    <?php if($record->household_members): ?>
        <div><p class="text-[10px] font-bold text-gray-400 uppercase">Household Members</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($record->household_members); ?></p></div>
    <?php endif; ?>
    <?php if($record->monthly_income !== null): ?>
        <div><p class="text-[10px] font-bold text-gray-400 uppercase">Monthly Household Income</p><p class="font-bold text-brand-navy text-sm mt-0.5">₱<?php echo e(number_format((float) $record->monthly_income, 2)); ?></p></div>
    <?php endif; ?>
    <?php if($record->details): ?>
        <div class="md:col-span-2"><p class="text-[10px] font-bold text-gray-400 uppercase"><?php echo e($config['details_label'] ?? 'Details'); ?></p><p class="text-gray-700 text-sm mt-0.5 leading-relaxed"><?php echo nl2br(e($record->details)); ?></p></div>
    <?php endif; ?>
</div>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\transactions\details\service.blade.php ENDPATH**/ ?>