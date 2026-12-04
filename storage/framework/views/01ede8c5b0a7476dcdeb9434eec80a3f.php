<?php $__env->startSection('title', 'Inter-Barangay Coordination'); ?>

<?php $__env->startSection('content'); ?>
<?php
    $tabs = ['incoming' => 'Incoming', 'outgoing' => 'Outgoing'];
    $filters = ['open' => 'Open', 'completed' => 'Completed', 'declined' => 'Declined', 'cancelled' => 'Cancelled', 'all' => 'All'];
?>
<div class="space-y-6">

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-extrabold text-brand-navy">Inter-Barangay Coordination</h2>
            <p class="text-sm text-gray-500">Ask other barangays for information, resources or help, and answer the requests they send you.</p>
        </div>
        <div class="flex gap-3 shrink-0">
            <a href="<?php echo e(route('admin.network.index')); ?>" class="bg-gray-100 hover:bg-gray-200 text-brand-navy font-bold text-sm px-4 py-2.5 rounded-xl transition">Browse barangays</a>
            <a href="<?php echo e(route('admin.coordination.create')); ?>" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold text-sm px-4 py-2.5 rounded-xl shadow-sm transition">New request</a>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <?php $__currentLoopData = [['Sent', $stats['sent']], ['Received', $stats['received']], ['Open conversations', $stats['open']], ['Completed', $stats['completed']]]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="bg-surface-card p-5 rounded-2xl border border-gray-100 shadow-sm">
                <p class="text-3xl font-black text-brand-navy"><?php echo e($value); ?></p>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mt-1"><?php echo e($label); ?></p>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 bg-surface-card rounded-2xl border border-gray-100 shadow-sm overflow-hidden">

            <!-- Tabs -->
            <div class="flex border-b border-gray-100 bg-white">
                <?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('admin.coordination.index', ['tab' => $key, 'status' => $filter])); ?>"
                       class="px-6 py-4 text-xs font-bold uppercase tracking-wider border-b-2 <?php echo e($tab === $key ? 'border-brand-teal text-brand-teal' : 'border-transparent text-gray-400 hover:text-gray-600'); ?>">
                        <?php echo e($label); ?> <?php if($waiting[$key] > 0): ?><span class="ml-1 bg-red-500 text-white rounded-full px-2 py-0.5 text-[10px]"><?php echo e($waiting[$key]); ?></span><?php endif; ?>
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap gap-2 px-6 py-3 bg-gray-50 border-b border-gray-100">
                <?php $__currentLoopData = $filters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('admin.coordination.index', ['tab' => $tab, 'status' => $key])); ?>"
                       class="text-xs font-bold px-3 py-1 rounded-full <?php echo e($filter === $key ? 'bg-brand-navy text-white' : 'bg-white text-gray-500 border border-gray-200 hover:bg-gray-100'); ?>"><?php echo e($label); ?></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>

            <!-- List -->
            <div class="divide-y divide-gray-100">
                <?php $__empty_1 = true; $__currentLoopData = $requests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php $other = $tab === 'incoming' ? $r->fromBarangay : $r->toBarangay; $mine = $r->needsReplyFrom($me); ?>
                    <a href="<?php echo e(route('admin.coordination.show', $r->id)); ?>" class="flex items-start gap-4 px-6 py-4 hover:bg-gray-50 transition">
                        <div class="w-10 h-10 rounded-xl bg-brand-navy text-white font-extrabold flex items-center justify-center shrink-0"><?php echo e(strtoupper(mb_substr(\Illuminate\Support\Str::after($other->name, 'Barangay '), 0, 1))); ?></div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <p class="font-bold text-brand-navy text-sm truncate"><?php echo e($r->subject); ?></p>
                                <?php if($r->priority === 'urgent'): ?><span class="text-[10px] font-bold bg-red-100 text-red-700 px-2 py-0.5 rounded-full uppercase">Urgent</span><?php endif; ?>
                            </div>
                            <p class="text-xs text-gray-500 mt-0.5"><?php echo e($tab === 'incoming' ? 'From' : 'To'); ?> <?php echo e($other->name); ?> · <?php echo e(\App\Models\CoordinationRequest::TYPES[$r->type] ?? $r->type); ?> · <?php echo e($r->reference_no); ?></p>
                            <p class="text-[11px] text-gray-400 mt-0.5">Last activity <?php echo e($r->last_message_at?->diffForHumans() ?? $r->created_at->diffForHumans()); ?></p>
                        </div>
                        <div class="flex flex-col items-end gap-1.5 shrink-0">
                            <?php echo $__env->make('admin.coordination._status', ['status' => $r->status], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            <?php if($mine): ?><span class="text-[10px] font-bold text-red-600">Needs your reply</span><?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <div class="px-6 py-14 text-center">
                        <p class="font-bold text-brand-navy"><?php echo e($tab === 'incoming' ? 'No incoming requests here.' : 'No outgoing requests here.'); ?></p>
                        <p class="text-sm text-gray-500 mt-1"><?php echo e($tab === 'outgoing' ? 'Send your first request to another barangay.' : 'Requests other barangays send you will appear here.'); ?></p>
                        <?php if($tab === 'outgoing'): ?><a href="<?php echo e(route('admin.coordination.create')); ?>" class="inline-block mt-4 bg-brand-teal text-white font-bold text-xs px-4 py-2 rounded-xl">New request</a><?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if($requests->hasPages()): ?><div class="px-6 py-4 border-t border-gray-100"><?php echo e($requests->links()); ?></div><?php endif; ?>
        </div>

        <!-- Side -->
        <div class="space-y-6">
            <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
                <h3 class="font-bold text-brand-navy mb-3">How it works</h3>
                <ol class="space-y-3 text-sm text-gray-600 list-decimal list-inside">
                    <li>Pick a barangay and send a request.</li>
                    <li>Their admin <strong>accepts</strong> or <strong>declines</strong> it.</li>
                    <li>Talk it through in the conversation.</li>
                    <li>Either side marks it <strong>completed</strong>.</li>
                </ol>
                <p class="text-xs text-gray-400 mt-4"><?php echo e($partners); ?> other active <?php echo e(\Illuminate\Support\Str::plural('barangay', $partners)); ?> can be reached from here.</p>
            </div>
            <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
                <h3 class="font-bold text-brand-navy mb-3">Request types</h3>
                <ul class="space-y-2 text-sm text-gray-600">
                    <?php $__currentLoopData = \App\Models\CoordinationRequest::TYPES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li>&bull; <?php echo e($label); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\inter-barangay.blade.php ENDPATH**/ ?>