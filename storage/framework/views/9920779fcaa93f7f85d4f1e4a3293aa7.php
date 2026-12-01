<?php $__env->startSection('title', $project->title); ?>
<?php $__env->startSection('header', 'Barangay Projects'); ?>
<?php $__env->startSection('sub-header', $project->category); ?>

<?php $__env->startSection('content'); ?>
<div class="max-w-4xl">
    <a href="<?php echo e(route('resident.infrastructure.index')); ?>" class="text-xs font-bold text-brand-teal">&larr; All projects</a>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mt-4">
        <article class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <?php if($project->hasBanner()): ?><img src="<?php echo e($project->bannerUrl()); ?>" alt="" class="w-full max-h-72 object-cover"><?php endif; ?>
            <div class="p-8 space-y-4">
                <div class="flex items-center gap-2"><?php echo $__env->make('partials.project-phase', ['phase' => $project->phase], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?> <?php if($project->isOverdue()): ?><span class="text-[10px] font-bold text-red-600">Past its target date</span><?php endif; ?></div>
                <h1 class="text-2xl font-extrabold text-brand-navy"><?php echo e($project->title); ?></h1>
                <?php echo $__env->make('partials.progress-bar', ['progress' => $project->progress], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <div class="text-sm text-gray-700 leading-relaxed"><?php echo nl2br(e($project->description)); ?></div>
            </div>
        </article>

        <aside class="space-y-4">
            <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm space-y-3 text-xs">
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">Location</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($project->location); ?></p></div>
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">Budget</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($project->budget !== null ? '₱'.number_format((float) $project->budget, 2) : 'Not stated'); ?></p></div>
                <?php if($project->fund_source): ?><div><p class="text-[10px] font-bold text-gray-400 uppercase">Fund source</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($project->fund_source); ?></p></div><?php endif; ?>
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">Timeline</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($project->start_date?->format('M j, Y') ?? 'TBA'); ?> to <?php echo e($project->target_date?->format('M j, Y') ?? 'TBA'); ?></p><?php if($project->completed_on): ?><p class="text-green-700 mt-0.5">Completed <?php echo e($project->completed_on->format('M j, Y')); ?></p><?php endif; ?></div>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
                <h3 class="font-bold text-brand-navy text-xs uppercase tracking-wider mb-3">Progress Updates</h3>
                <ol class="space-y-4">
                    <?php $__empty_1 = true; $__currentLoopData = $project->updates; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <li class="flex gap-3"><span class="mt-1.5 w-2.5 h-2.5 rounded-full bg-teal-500 shrink-0"></span><div class="text-xs"><p class="font-bold text-brand-navy"><?php echo e($u->progress); ?>% · <?php echo e(ucwords(str_replace('_', ' ', $u->phase))); ?></p><p class="text-gray-600 mt-0.5"><?php echo e($u->note); ?></p><p class="text-[10px] text-gray-400 mt-0.5"><?php echo e($u->created_at->format('M j, Y')); ?></p></div></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <li class="text-xs text-gray-400">No updates posted yet.</li>
                    <?php endif; ?>
                </ol>
            </div>
        </aside>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/resident/infrastructure/show.blade.php ENDPATH**/ ?>