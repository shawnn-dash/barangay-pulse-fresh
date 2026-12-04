<?php
    $attachmentUrl = $record->attachment_path
        ? ($audience === 'admin' ? route('admin.reports.attachment', $record->id) : route('resident.reports.attachment', $record->reference_no))
        : null;
?>
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Category</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($record->category); ?></p></div>
    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Location</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($record->location); ?></p></div>
    <div class="md:col-span-2"><p class="text-[10px] font-bold text-gray-400 uppercase">Title</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($record->title); ?></p></div>
    <div class="md:col-span-2"><p class="text-[10px] font-bold text-gray-400 uppercase">Description</p><p class="text-gray-700 text-sm mt-0.5 leading-relaxed"><?php echo nl2br(e($record->description)); ?></p></div>
    <?php if($attachmentUrl): ?>
        <div class="md:col-span-2"><p class="text-[10px] font-bold text-gray-400 uppercase mb-1">Attached Photo</p><img src="<?php echo e($attachmentUrl); ?>" alt="Photo attached to this report" class="max-h-72 rounded-xl border border-gray-100"></div>
    <?php endif; ?>
</div>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\transactions\details\report.blade.php ENDPATH**/ ?>