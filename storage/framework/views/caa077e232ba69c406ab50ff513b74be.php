<?php $__env->startSection('title', 'Barangay Projects'); ?>
<?php $__env->startSection('header', 'Barangay Projects'); ?>
<?php $__env->startSection('sub-header', 'Infrastructure in ' . (auth()->user()->barangay->name ?? 'your barangay')); ?>

<?php $__env->startSection('content'); ?>
<div class="grid grid-cols-3 gap-4 mb-6">
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm text-center"><p class="text-3xl font-extrabold text-brand-navy"><?php echo e($metrics['total']); ?></p><p class="text-[10px] font-bold text-gray-400 uppercase mt-1">Total Projects</p></div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm text-center"><p class="text-3xl font-extrabold text-blue-600"><?php echo e($metrics['ongoing']); ?></p><p class="text-[10px] font-bold text-gray-400 uppercase mt-1">Ongoing</p></div>
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm text-center"><p class="text-3xl font-extrabold text-green-600"><?php echo e($metrics['completed']); ?></p><p class="text-[10px] font-bold text-gray-400 uppercase mt-1">Completed</p></div>
</div>

<form method="GET" action="<?php echo e(route('resident.infrastructure.index')); ?>" class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm mb-6 flex flex-wrap gap-3 items-center">
    <input type="text" name="q" value="<?php echo e($term); ?>" placeholder="Search projects..." class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-4 py-2.5 outline-none focus:ring-2 focus:ring-brand-teal w-64">
    <select name="phase" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none">
        <option value="">All statuses</option>
        <?php $__currentLoopData = $phases; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($p); ?>" <?php if($phase === $p): echo 'selected'; endif; ?>><?php echo e(ucwords(str_replace('_', ' ', $p))); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <select name="category" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none">
        <option value="">All categories</option>
        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c); ?>" <?php if($category === $c): echo 'selected'; endif; ?>><?php echo e($c); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2.5 rounded-xl text-xs">Filter</button>
</form>

<?php if($projects->isEmpty()): ?>
    <div class="bg-white p-12 rounded-2xl border border-gray-100 text-center text-gray-400 text-sm">No projects to show yet.</div>
<?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
        <?php $__currentLoopData = $projects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e(route('resident.infrastructure.show', $p->id)); ?>" class="bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:border-teal-100 transition overflow-hidden flex flex-col group">
                <?php if($p->hasBanner()): ?><img src="<?php echo e($p->bannerUrl()); ?>" alt="" class="h-36 w-full object-cover"><?php else: ?><div class="h-36 w-full bg-gradient-to-br from-teal-50 to-teal-100 flex items-center justify-center text-4xl">🏗️</div><?php endif; ?>
                <div class="p-5 flex-1 flex flex-col">
                    <div class="flex items-center justify-between mb-2"><span class="text-[10px] font-bold text-teal-600 uppercase"><?php echo e($p->category); ?></span><?php echo $__env->make('partials.project-phase', ['phase' => $p->phase], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                    <h3 class="font-bold text-gray-900 mb-1 group-hover:text-teal-700 transition"><?php echo e($p->title); ?></h3>
                    <p class="text-[11px] text-gray-400 mb-3">📍 <?php echo e($p->location); ?></p>
                    <p class="text-xs text-gray-500 flex-1"><?php echo e($p->excerpt()); ?></p>
                    <div class="mt-4"><?php echo $__env->make('partials.progress-bar', ['progress' => $p->progress], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                    <p class="text-teal-600 font-bold text-[11px] mt-3 text-right">View Progress &rarr;</p>
                </div>
            </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <div class="mt-6"><?php echo e($projects->links()); ?></div>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/resident/infrastructure/index.blade.php ENDPATH**/ ?>