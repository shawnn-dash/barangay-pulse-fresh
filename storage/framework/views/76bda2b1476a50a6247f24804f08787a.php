<?php $__env->startSection('title', 'Announcements'); ?>
<?php $__env->startSection('header', 'Barangay Announcements'); ?>
<?php $__env->startSection('sub-header', 'Latest updates from ' . (auth()->user()->barangay->name ?? 'your barangay')); ?>

<?php $__env->startSection('content'); ?>
<form method="GET" action="<?php echo e(route('resident.announcements.index')); ?>" class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm mb-6 flex flex-wrap gap-3 items-center">
    <input type="text" name="q" value="<?php echo e($term); ?>" placeholder="Search announcements..." class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-4 py-2.5 outline-none focus:ring-2 focus:ring-brand-teal w-64">
    <select name="category" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none">
        <option value="">All categories</option>
        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c); ?>" <?php if($category === $c): echo 'selected'; endif; ?>><?php echo e($c); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2.5 rounded-xl text-xs">Filter</button>
</form>

<?php if($announcements->isEmpty()): ?>
    <div class="bg-white p-12 rounded-2xl border border-gray-100 text-center text-gray-400 text-sm">No announcements yet. Check back soon.</div>
<?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
        <?php $__currentLoopData = $announcements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e(route('resident.announcements.show', $a->id)); ?>" class="bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:border-teal-100 transition overflow-hidden flex flex-col group">
                <?php if($a->hasBanner()): ?>
                    <img src="<?php echo e($a->bannerUrl()); ?>" alt="" class="h-40 w-full object-cover">
                <?php else: ?>
                    <div class="h-40 w-full bg-gradient-to-br from-teal-50 to-teal-100 flex items-center justify-center text-4xl">📢</div>
                <?php endif; ?>
                <div class="p-5 flex-1 flex flex-col">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="bg-teal-50 text-teal-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase"><?php echo e($a->category); ?></span>
                        <?php if($a->is_urgent): ?><span class="bg-red-100 text-red-700 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">URGENT</span><?php endif; ?>
                    </div>
                    <h3 class="font-bold text-gray-900 mb-2 group-hover:text-teal-700 transition"><?php echo e($a->title); ?></h3>
                    <p class="text-xs text-gray-500 leading-relaxed flex-1"><?php echo e($a->excerpt()); ?></p>
                    <div class="flex justify-between items-center mt-4 text-[11px]">
                        <span class="text-gray-400"><?php echo e($a->published_at->format('F j, Y')); ?></span>
                        <span class="text-teal-600 font-bold">Read more &rarr;</span>
                    </div>
                </div>
            </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <div class="mt-6"><?php echo e($announcements->links()); ?></div>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\resident\announcements\index.blade.php ENDPATH**/ ?>