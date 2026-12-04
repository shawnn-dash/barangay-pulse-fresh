<?php $__env->startSection('title', 'Resident Records & Verification'); ?>

<?php $__env->startSection('content'); ?>
<!-- Top Filter Bar -->
<form method="GET" action="<?php echo e(route('admin.residents.index')); ?>" class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm mb-6 flex flex-col lg:flex-row justify-between items-center gap-4">
    <div class="relative w-full lg:w-80">
        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">🔍</span>
        <input type="text" name="q" value="<?php echo e(request('q')); ?>" placeholder="Search name, email, phone, address..." class="w-full bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl pl-10 pr-4 py-2.5 outline-none focus:ring-2 focus:ring-brand-teal">
    </div>
    <div class="flex flex-wrap items-center gap-3 w-full lg:w-auto justify-between lg:justify-end">
        <div class="flex items-center gap-2 text-xs font-bold text-gray-600">
            <span>PUROK:</span>
            <select name="purok" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2 outline-none">
                <option value="">All Puroks</option>
                <?php $__currentLoopData = $puroks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $purok): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($purok); ?>" <?php if(request('purok') === $purok): echo 'selected'; endif; ?>><?php echo e($purok); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div class="flex items-center gap-2 text-xs font-bold text-gray-600">
            <span>STATUS:</span>
            <select name="status" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2 outline-none">
                <option value="">All Status</option>
                <option value="verified" <?php if(request('status') === 'verified'): echo 'selected'; endif; ?>>Verified</option>
                <option value="pending" <?php if(request('status') === 'pending'): echo 'selected'; endif; ?>>Pending Verification</option>
                <option value="needs_correction" <?php if(request('status') === 'needs_correction'): echo 'selected'; endif; ?>>Needs Correction</option>
                <option value="inactive" <?php if(request('status') === 'inactive'): echo 'selected'; endif; ?>>Deactivated</option>
            </select>
        </div>
        <div class="flex items-center gap-2 text-xs font-bold text-gray-600">
            <span>TYPE:</span>
            <select name="type" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2 outline-none">
                <option value="">All</option>
                <option value="resident" <?php if(request('type') === 'resident'): echo 'selected'; endif; ?>>Resident</option>
                <option value="youth" <?php if(request('type') === 'youth'): echo 'selected'; endif; ?>>Youth / SK</option>
            </select>
        </div>
        <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2.5 rounded-xl text-xs shadow-sm">Filter</button>
        <a href="<?php echo e(route('admin.residents.create')); ?>" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-4 py-2.5 rounded-xl text-xs shadow-sm transition">+ Add Resident</a>
    </div>
</form>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <!-- Left Column: Resident Directory Table -->
    <div class="xl:col-span-2 bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-6">
        <h3 class="font-bold text-brand-navy text-base">Resident Directory</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                        <th class="pb-3">Full Name</th>
                        <th class="pb-3">Address / Purok</th>
                        <th class="pb-3">Status</th>
                        <th class="pb-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 text-xs">
                    <?php $__empty_1 = true; $__currentLoopData = $residents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="hover:bg-gray-50/50 transition <?php echo e($r->verification_status === 'pending' && $r->is_active ? 'bg-teal-50/20' : ''); ?>">
                            <td class="py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-brand-teal text-white flex items-center justify-center font-bold"><?php echo e($r->initial()); ?></div>
                                    <div>
                                        <p class="font-bold text-brand-navy"><?php echo e($r->name); ?></p>
                                        <p class="text-[10px] text-gray-400"><?php echo e($r->email); ?><?php if($r->isYouth()): ?> · Youth / SK <?php endif; ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4">
                                <p class="font-bold text-brand-navy"><?php echo e($r->address ?: '—'); ?></p>
                                <?php if($r->purok): ?><p class="text-[10px] text-brand-teal font-bold uppercase"><?php echo e($r->purok); ?></p><?php endif; ?>
                            </td>
                            <td class="py-4"><?php echo $__env->make('admin.residents._badge', ['resident' => $r], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                            <td class="py-4 text-right">
                                <?php if($r->verification_status === 'pending' && $r->is_active): ?>
                                    <a href="<?php echo e(route('admin.residents.show', $r)); ?>" class="inline-block bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-4 py-1.5 rounded-xl text-xs shadow-sm transition">Review</a>
                                <?php else: ?>
                                    <a href="<?php echo e(route('admin.residents.show', $r)); ?>" class="inline-block bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold px-3 py-1.5 rounded-xl text-xs transition">View Profile</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="4" class="py-10 text-center text-gray-400">No residents found. Residents appear here when they register for your barangay.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="pt-4 border-t border-gray-100 text-xs text-gray-500 font-medium">
            <p class="mb-3">Showing <?php echo e($residents->count()); ?> of <?php echo e($residents->total()); ?> resident(s)</p>
            <?php echo e($residents->links()); ?>

        </div>
    </div>

    <!-- Right Column: Review Verification & Stats -->
    <div class="space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-4">
            <div class="flex justify-between items-center">
                <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Review Verification</h3>
                <?php if($counts['pending'] > 0): ?><span class="bg-amber-100 text-amber-800 text-[9px] font-extrabold px-2.5 py-0.5 rounded-full"><?php echo e($counts['pending']); ?> WAITING</span><?php endif; ?>
            </div>
            <?php if($nextPending): ?>
                <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-xl border border-gray-100">
                    <div class="w-10 h-10 rounded-full bg-brand-teal text-white flex items-center justify-center font-bold"><?php echo e($nextPending->initial()); ?></div>
                    <div>
                        <h4 class="font-bold text-brand-navy text-xs"><?php echo e($nextPending->name); ?></h4>
                        <p class="text-[10px] text-gray-400"><?php echo e($nextPending->purok ?: 'No purok given'); ?> · <?php echo e($nextPending->phone ?: 'No phone'); ?></p>
                    </div>
                </div>
                <p class="text-[11px] text-gray-500">Registered <?php echo e($nextPending->created_at->diffForHumans()); ?>.</p>
                <div class="space-y-2 pt-2">
                    <form method="POST" action="<?php echo e(route('admin.residents.verify', $nextPending)); ?>">
                        <?php echo csrf_field(); ?>
                        <button type="submit" class="w-full bg-brand-teal hover:bg-brand-tealHover text-white font-bold py-2.5 rounded-xl text-xs shadow-sm transition">Verify Resident</button>
                    </form>
                    <a href="<?php echo e(route('admin.residents.show', $nextPending)); ?>" class="block text-center border border-gray-200 text-gray-700 hover:bg-gray-50 font-bold py-2 rounded-xl text-xs transition">Open record / Request Correction</a>
                </div>
            <?php else: ?>
                <p class="text-xs text-gray-400">Nobody is waiting for verification right now.</p>
            <?php endif; ?>
        </div>

        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
            <h3 class="font-bold text-brand-navy text-sm mb-4">Verification Stats</h3>
            <div class="grid grid-cols-2 gap-4 text-center">
                <div class="p-4 bg-teal-50/50 rounded-xl border border-teal-100">
                    <p class="text-2xl font-extrabold text-brand-teal"><?php echo e($counts['verified']); ?></p>
                    <p class="text-[9px] font-bold text-gray-400 uppercase tracking-wider mt-1">Total Verified</p>
                </div>
                <div class="p-4 bg-amber-50/50 rounded-xl border border-amber-100">
                    <p class="text-2xl font-extrabold text-amber-600"><?php echo e($counts['pending']); ?></p>
                    <p class="text-[9px] font-bold text-gray-400 uppercase tracking-wider mt-1">Awaiting Review</p>
                </div>
                <div class="p-4 bg-red-50/50 rounded-xl border border-red-100">
                    <p class="text-2xl font-extrabold text-red-600"><?php echo e($counts['needs_correction']); ?></p>
                    <p class="text-[9px] font-bold text-gray-400 uppercase tracking-wider mt-1">Needs Correction</p>
                </div>
                <div class="p-4 bg-gray-50 rounded-xl border border-gray-100">
                    <p class="text-2xl font-extrabold text-brand-navy"><?php echo e($counts['total']); ?></p>
                    <p class="text-[9px] font-bold text-gray-400 uppercase tracking-wider mt-1">All Residents</p>
                </div>
            </div>
        </div>

        <div class="bg-brand-navy p-6 rounded-2xl text-white space-y-2 shadow-sm">
            <h4 class="font-bold text-xs uppercase tracking-wider text-teal-400">Verification Tip</h4>
            <p class="text-[11px] text-gray-300 leading-relaxed">
                Check each resident's name, address and purok against your barangay records before verifying. Use "Request Correction" to tell them what to fix.
            </p>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\residents\index.blade.php ENDPATH**/ ?>