<?php $__env->startSection('title', 'Barangay Activities'); ?>
<?php $__env->startSection('header', 'Barangay Activities'); ?>
<?php $__env->startSection('sub-header', 'Events and programs in ' . (auth()->user()->barangay->name ?? 'your barangay')); ?>

<?php $__env->startSection('content'); ?>
<div class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm mb-6 space-y-4">
    <div class="flex flex-wrap gap-2">
        <?php $__currentLoopData = ['' => 'All', 'upcoming' => 'Upcoming', 'past' => 'Past']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e(route('resident.activities.index', array_filter(['when' => $key, 'category' => $category, 'q' => $term]))); ?>" class="px-4 py-1.5 rounded-full text-xs font-bold transition <?php echo e($when === $key ? 'bg-brand-teal text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'); ?>"><?php echo e($label); ?></a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <form method="GET" action="<?php echo e(route('resident.activities.index')); ?>" class="flex flex-wrap gap-3">
        <?php if($when !== ''): ?><input type="hidden" name="when" value="<?php echo e($when); ?>"><?php endif; ?>
        <input type="text" name="q" value="<?php echo e($term); ?>" placeholder="Search events..." class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-4 py-2.5 outline-none focus:ring-2 focus:ring-brand-teal w-64">
        <select name="category" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none">
            <option value="">All types</option>
            <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c); ?>" <?php if($category === $c): echo 'selected'; endif; ?>><?php echo e($c); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2.5 rounded-xl text-xs">Filter</button>
    </form>
</div>

<?php if($activities->isEmpty()): ?>
    <div class="bg-white p-12 rounded-2xl border border-gray-100 text-center text-gray-400 text-sm">No activities found.</div>
<?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
        <?php $__currentLoopData = $activities; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php $mine = $a->registrations->first(); $joined = $mine && in_array($mine->status, \App\Models\ActivityRegistration::ACTIVE, true); ?>
            <a href="<?php echo e(route('resident.activities.show', $a->id)); ?>" class="bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:border-teal-100 transition overflow-hidden flex flex-col group">
                <div class="relative">
                    <?php if($a->hasBanner()): ?>
                        <img src="<?php echo e($a->bannerUrl()); ?>" alt="" class="h-36 w-full object-cover">
                    <?php else: ?>
                        <div class="h-36 w-full bg-gradient-to-br from-teal-50 to-teal-100 flex items-center justify-center text-4xl">🎉</div>
                    <?php endif; ?>
                    <div class="absolute top-3 left-3 bg-white rounded-xl px-3 py-1.5 text-center shadow-sm">
                        <p class="text-[10px] font-extrabold text-teal-600 uppercase"><?php echo e($a->starts_at->format('M')); ?></p>
                        <p class="text-lg font-extrabold text-gray-900 leading-none"><?php echo e($a->starts_at->format('d')); ?></p>
                    </div>
                    <?php if($a->isCancelled()): ?><span class="absolute top-3 right-3 bg-red-600 text-white text-[10px] font-extrabold px-2.5 py-1 rounded-full">CANCELLED</span><?php endif; ?>
                </div>
                <div class="p-5 flex-1 flex flex-col">
                    <p class="text-[10px] font-bold text-teal-600 uppercase mb-1"><?php echo e($a->category); ?><?php if($a->participation === 'youth'): ?> · Youth / SK <?php endif; ?></p>
                    <h3 class="font-bold text-gray-900 mb-2 group-hover:text-teal-700 transition"><?php echo e($a->title); ?></h3>
                    <p class="text-xs text-gray-500 flex-1"><?php echo e($a->excerpt()); ?></p>
                    <div class="mt-4 space-y-1 text-[11px] text-gray-500">
                        <p>🕒 <?php echo e($a->starts_at->format('g:i A')); ?><?php if($a->ends_at): ?> – <?php echo e($a->ends_at->format('g:i A')); ?><?php endif; ?> · 📍 <?php echo e($a->venue); ?></p>
                        <p>👥 <?php echo e($a->taken_count); ?><?php if($a->capacity): ?> / <?php echo e($a->capacity); ?><?php endif; ?> registered</p>
                    </div>
                    <div class="flex justify-between items-center mt-4 text-[11px]">
                        <?php if($joined): ?><span class="bg-green-50 text-green-700 font-bold px-2.5 py-0.5 rounded-full">✓ You are registered</span><?php else: ?><span></span><?php endif; ?>
                        <span class="text-teal-600 font-bold">View Details &rarr;</span>
                    </div>
                </div>
            </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <div class="mt-6"><?php echo e($activities->links()); ?></div>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\resident\activities\index.blade.php ENDPATH**/ ?>