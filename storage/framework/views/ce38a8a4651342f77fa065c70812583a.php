<?php $__env->startSection('title', 'Barangay Network'); ?>

<?php $__env->startSection('content'); ?>
<?php $home = auth()->user()->barangay; ?>
<div class="space-y-6">

    <!-- Banner -->
    <div class="bg-brand-navy p-8 rounded-2xl text-white shadow-sm relative overflow-hidden flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="absolute -right-12 -bottom-12 w-48 h-48 bg-brand-teal rounded-full filter blur-3xl opacity-20"></div>
        <div class="relative z-10">
            <span class="bg-brand-teal text-white text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-wider">Home Barangay: <?php echo e($home->name); ?></span>
            <h2 class="text-2xl font-extrabold mt-3">Barangay Network</h2>
            <p class="text-sm text-gray-300 mt-1 max-w-xl">Browse the other barangays on the platform: their public announcements, events and projects. Reach out through the Inter-Barangay desk when you need information, resources or a hand.</p>
        </div>
        <div class="relative z-10 flex gap-3 shrink-0">
            <a href="<?php echo e(route('admin.network.show', $home->id)); ?>" class="bg-white/10 hover:bg-white/20 text-white font-bold px-4 py-2 rounded-xl text-xs transition">How we appear</a>
            <a href="<?php echo e(route('admin.coordination.create')); ?>" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-4 py-2 rounded-xl text-xs transition">New request</a>
        </div>
    </div>

    <!-- Search -->
    <form method="GET" action="<?php echo e(route('admin.network.index')); ?>" class="flex gap-3">
        <label for="q" class="sr-only">Search barangays</label>
        <input id="q" type="search" name="q" value="<?php echo e($search); ?>" placeholder="Search by barangay, municipality or province" maxlength="80"
               class="flex-1 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-teal">
        <button class="bg-brand-navy text-white font-bold text-sm px-5 rounded-xl hover:opacity-90">Search</button>
        <?php if($search !== ''): ?><a href="<?php echo e(route('admin.network.index')); ?>" class="self-center text-xs font-bold text-brand-teal">Clear</a><?php endif; ?>
    </form>

    <!-- Directory -->
    <?php if($barangays->isEmpty()): ?>
        <div class="bg-surface-card rounded-2xl border border-gray-100 p-12 text-center">
            <?php if($totalOthers === 0): ?>
                <p class="font-bold text-brand-navy">You are the only active barangay for now.</p>
                <p class="text-sm text-gray-500 mt-1">Other barangays will appear here as soon as the Super Admin activates them.</p>
            <?php else: ?>
                <p class="font-bold text-brand-navy">No barangay matches "<?php echo e($search); ?>".</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-5">
            <?php $__currentLoopData = $barangays; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="bg-surface-card rounded-2xl border border-gray-100 shadow-sm p-6 flex flex-col">
                    <div class="flex items-start gap-3">
                        <div class="w-11 h-11 rounded-xl bg-brand-navy text-white font-extrabold flex items-center justify-center shrink-0"><?php echo e(strtoupper(mb_substr(\Illuminate\Support\Str::after($b->name, 'Barangay '), 0, 1))); ?></div>
                        <div class="min-w-0">
                            <h3 class="font-bold text-brand-navy leading-tight"><?php echo e($b->name); ?></h3>
                            <p class="text-xs text-gray-400"><?php echo e($b->municipality); ?>, <?php echo e($b->province); ?></p>
                        </div>
                        <?php if(($open[$b->id] ?? 0) > 0): ?>
                            <a href="<?php echo e(route('admin.coordination.index', ['status' => 'open'])); ?>" class="ml-auto shrink-0 text-[10px] font-bold bg-blue-100 text-blue-800 px-2 py-1 rounded-full" title="Open conversations with this barangay"><?php echo e($open[$b->id]); ?> open</a>
                        <?php endif; ?>
                    </div>

                    <dl class="grid grid-cols-3 gap-2 text-center mt-5">
                        <div class="bg-gray-50 rounded-xl py-2"><dt class="text-[10px] text-gray-400 uppercase font-bold">Residents</dt><dd class="font-black text-brand-navy"><?php echo e(number_format($residents[$b->id] ?? 0)); ?></dd></div>
                        <div class="bg-gray-50 rounded-xl py-2"><dt class="text-[10px] text-gray-400 uppercase font-bold">Projects</dt><dd class="font-black text-brand-navy"><?php echo e($projects[$b->id] ?? 0); ?></dd></div>
                        <div class="bg-gray-50 rounded-xl py-2"><dt class="text-[10px] text-gray-400 uppercase font-bold">Events</dt><dd class="font-black text-brand-navy"><?php echo e($events[$b->id] ?? 0); ?></dd></div>
                    </dl>

                    <div class="mt-5 flex gap-2 pt-1 mt-auto">
                        <a href="<?php echo e(route('admin.network.show', $b->id)); ?>" class="flex-1 text-center bg-gray-100 hover:bg-gray-200 text-brand-navy font-bold text-xs py-2.5 rounded-xl transition">View profile</a>
                        <a href="<?php echo e(route('admin.coordination.create', ['to' => $b->id])); ?>" class="flex-1 text-center bg-brand-teal hover:bg-brand-tealHover text-white font-bold text-xs py-2.5 rounded-xl transition">Send request</a>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <p class="text-xs text-gray-400">Residents, projects (ongoing) and events (upcoming, open to all) are public counts. Private records are never shared between barangays.</p>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\network.blade.php ENDPATH**/ ?>