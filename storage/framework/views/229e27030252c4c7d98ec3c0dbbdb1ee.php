<?php $__env->startSection('title', $title); ?>
<?php $__env->startSection('header', $title); ?>
<?php $__env->startSection('sub-header', 'Reference ' . $record->reference_no); ?>

<?php $__env->startSection('content'); ?>
<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="xl:col-span-2 space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-100">
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase">Reference Number</p>
                    <p class="font-extrabold text-brand-navy text-lg select-all"><?php echo e($record->reference_no); ?></p>
                    <p class="text-[11px] text-gray-400">Submitted <?php echo e($record->created_at->format('F j, Y g:i A')); ?></p>
                </div>
                <?php echo $__env->make('transactions._badge', ['status' => $record->status], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>

            <?php echo $__env->make($detailsView, ['record' => $record, 'audience' => 'resident'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

            <?php if($record->admin_remarks): ?>
                <div class="p-4 rounded-xl bg-teal-50 border border-teal-100 text-xs">
                    <p class="text-[10px] font-bold text-brand-teal uppercase mb-1">Message from your barangay</p>
                    <p class="text-gray-700 leading-relaxed"><?php echo nl2br(e($record->admin_remarks)); ?></p>
                </div>
            <?php endif; ?>
        </div>

        <div class="flex flex-wrap gap-3">
            <a href="<?php echo e(route('resident.transactions')); ?>" class="bg-surface-card border border-gray-200 hover:bg-gray-50 text-brand-navy font-bold px-4 py-2 rounded-xl text-xs transition">&larr; My Transactions</a>
            <?php if($record->isEditable()): ?>
                <a href="<?php echo e(route("resident.{$name}.edit", $record->reference_no)); ?>" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-4 py-2 rounded-xl text-xs shadow-sm transition">Edit</a>
            <?php endif; ?>
            <?php if($record->isCancellable()): ?>
                <form method="POST" action="<?php echo e(route("resident.{$name}.cancel", $record->reference_no)); ?>" onsubmit="return confirm('Cancel this? It will stay in your history but will no longer be processed.')">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="border border-red-200 text-red-600 hover:bg-red-50 font-bold px-4 py-2 rounded-xl text-xs transition">Cancel Request</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div>
        <?php echo $__env->make('transactions._timeline', ['record' => $record, 'audience' => 'resident'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\resident\transactions\show.blade.php ENDPATH**/ ?>