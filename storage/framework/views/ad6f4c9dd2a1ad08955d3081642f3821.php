<?php $__env->startSection('title', $announcement->title); ?>
<?php $__env->startSection('header', 'Barangay Announcements'); ?>
<?php $__env->startSection('sub-header', $announcement->category); ?>

<?php $__env->startSection('content'); ?>
<div class="max-w-3xl">
    <a href="<?php echo e(route('resident.announcements.index')); ?>" class="text-xs font-bold text-brand-teal">&larr; All announcements</a>
    <article class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden mt-4">
        <?php if($announcement->hasBanner()): ?><img src="<?php echo e($announcement->bannerUrl()); ?>" alt="" class="w-full max-h-80 object-cover"><?php endif; ?>
        <div class="p-8 space-y-4">
            <div class="flex flex-wrap items-center gap-2">
                <span class="bg-teal-50 text-teal-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase"><?php echo e($announcement->category); ?></span>
                <?php if($announcement->is_urgent): ?><span class="bg-red-100 text-red-700 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">URGENT</span><?php endif; ?>
                <?php if($announcement->audience_purok): ?><span class="bg-gray-100 text-gray-600 text-[10px] font-bold px-2.5 py-0.5 rounded-full">For <?php echo e($announcement->audience_purok); ?></span><?php endif; ?>
            </div>
            <h1 class="text-2xl font-extrabold text-brand-navy"><?php echo e($announcement->title); ?></h1>
            <p class="text-[11px] text-gray-400">Posted <?php echo e($announcement->published_at->format('F j, Y g:i A')); ?><?php if($announcement->author): ?> by <?php echo e($announcement->author->name); ?><?php endif; ?></p>
            <div class="text-sm text-gray-700 leading-relaxed"><?php echo nl2br(e($announcement->body)); ?></div>
        </div>
    </article>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/resident/announcements/show.blade.php ENDPATH**/ ?>