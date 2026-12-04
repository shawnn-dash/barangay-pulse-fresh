<?php $__env->startSection('title', 'Resident Feedback & Complaints'); ?>

<?php $__env->startSection('content'); ?>
<?php $maxWeek = max(1, collect($trend)->max('total')); ?>
<div class="mb-6">
    <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Feedback</div>
    <h2 class="text-2xl font-extrabold text-brand-navy">Resident Feedback &amp; Complaints</h2>
    <p class="text-xs text-gray-500 mt-0.5">The Freedom Wall of <?php echo e(auth()->user()->barangay->name ?? 'your barangay'); ?>: reply officially, track concerns and moderate.</p>
</div>

<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    <div class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm"><p class="text-[10px] font-bold text-gray-400 uppercase">Total Posts</p><p class="text-2xl font-extrabold text-brand-navy mt-1"><?php echo e($summary['total']); ?></p></div>
    <div class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm"><p class="text-[10px] font-bold text-gray-400 uppercase">Unresolved</p><p class="text-2xl font-extrabold text-yellow-600 mt-1"><?php echo e($summary['unresolved']); ?></p></div>
    <div class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm"><p class="text-[10px] font-bold text-gray-400 uppercase">Reported</p><p class="text-2xl font-extrabold text-red-600 mt-1"><?php echo e($summary['reported']); ?></p></div>
    <div class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm"><p class="text-[10px] font-bold text-gray-400 uppercase">Hidden</p><p class="text-2xl font-extrabold text-gray-600 mt-1"><?php echo e($summary['hidden']); ?></p></div>
    <div class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm"><p class="text-[10px] font-bold text-gray-400 uppercase">Average Rating</p><p class="text-2xl font-extrabold text-amber-500 mt-1"><?php echo e($summary['rating'] !== null ? number_format((float) $summary['rating'], 1).' ★' : '—'); ?></p></div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="xl:col-span-2 space-y-4">
        <form method="GET" action="<?php echo e(route('admin.feedback.index')); ?>" class="bg-surface-card p-4 rounded-2xl border border-gray-100 shadow-sm flex flex-wrap gap-3 items-center">
            <input type="text" name="q" value="<?php echo e($term); ?>" placeholder="Search message or resident..." class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-4 py-2.5 outline-none focus:ring-2 focus:ring-brand-teal w-56">
            <select name="type" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none"><option value="">All types</option><?php $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($key); ?>" <?php if($type === $key): echo 'selected'; endif; ?>><?php echo e($label); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
            <select name="status" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none"><option value="">Any status</option><?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($s); ?>" <?php if($status === $s): echo 'selected'; endif; ?>><?php echo e(ucwords(str_replace('_', ' ', $s))); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
            <select name="flag" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none"><option value="">All posts</option><option value="reported" <?php if($flag === 'reported'): echo 'selected'; endif; ?>>Reported</option><option value="hidden" <?php if($flag === 'hidden'): echo 'selected'; endif; ?>>Hidden</option></select>
            <select name="sort" class="bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2.5 outline-none"><option value="newest" <?php if($sort === 'newest'): echo 'selected'; endif; ?>>Newest first</option><option value="rating" <?php if($sort === 'rating'): echo 'selected'; endif; ?>>Highest rating</option></select>
            <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2.5 rounded-xl text-xs">Filter</button>
        </form>

        <div class="bg-surface-card rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead><tr class="border-b border-gray-100 text-[10px] font-bold text-gray-400 uppercase tracking-wider bg-gray-50"><th class="px-5 py-3">Resident</th><th class="px-5 py-3">Rating</th><th class="px-5 py-3">Feedback</th><th class="px-5 py-3">Date</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Action</th></tr></thead>
                    <tbody class="divide-y divide-gray-50 text-xs">
                        <?php $__empty_1 = true; $__currentLoopData = $posts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $post): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr class="hover:bg-gray-50/50 transition <?php echo e($post->is_hidden ? 'opacity-60' : ''); ?>">
                                <td class="px-5 py-4"><p class="font-bold text-brand-navy"><?php echo e($post->author?->name ?? 'Resident'); ?></p><?php if($post->is_anonymous): ?><p class="text-[10px] text-gray-400">posted anonymously</p><?php endif; ?></td>
                                <td class="px-5 py-4 text-amber-500 whitespace-nowrap"><?php echo e($post->rating ? str_repeat('★', $post->rating) : '—'); ?></td>
                                <td class="px-5 py-4 max-w-xs"><span class="text-[9px] font-bold uppercase text-teal-700 bg-teal-50 px-2 py-0.5 rounded"><?php echo e($post->typeLabel()); ?></span><p class="text-gray-600 truncate mt-1"><?php echo e(\Illuminate\Support\Str::limit($post->message, 90)); ?></p><p class="text-[10px] text-gray-400"><?php echo e($post->replies_count); ?> replies · <?php echo e($post->likes_count); ?> likes</p></td>
                                <td class="px-5 py-4 text-gray-500 whitespace-nowrap"><?php echo e($post->created_at->format('M j, Y')); ?></td>
                                <td class="px-5 py-4 space-y-1">
                                    <?php if($post->status): ?><span class="block <?php echo e($post->status === 'resolved' ? 'bg-green-50 text-green-700' : ($post->status === 'in_review' ? 'bg-blue-50 text-blue-700' : 'bg-yellow-50 text-yellow-700')); ?> text-[10px] font-bold px-2.5 py-0.5 rounded-full w-fit"><?php echo e(ucwords(str_replace('_', ' ', $post->status))); ?></span><?php endif; ?>
                                    <?php if($post->open_reports_count): ?><span class="block bg-red-50 text-red-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full w-fit"><?php echo e($post->open_reports_count); ?> report(s)</span><?php endif; ?>
                                    <?php if($post->is_hidden): ?><span class="block bg-gray-200 text-gray-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full w-fit">Hidden</span><?php endif; ?>
                                </td>
                                <td class="px-5 py-4 text-right"><a href="<?php echo e(route('admin.feedback.show', $post->id)); ?>" class="inline-block bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-4 py-1.5 rounded-xl text-xs transition">Open</a></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="6" class="px-6 py-12 text-center text-gray-400">No feedback found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-4 border-t border-gray-100 text-xs text-gray-500"><p class="mb-3">Showing <?php echo e($posts->count()); ?> of <?php echo e($posts->total()); ?></p><?php echo e($posts->links()); ?></div>
        </div>
    </div>

    <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm h-fit">
        <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider mb-1">Feedback Volume</h3>
        <p class="text-[11px] text-gray-400 mb-4">Posts per week, last 6 weeks</p>
        <div class="flex items-end gap-3 h-36">
            <?php $__currentLoopData = $trend; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $week): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="flex-1 flex flex-col items-center justify-end h-full">
                    <span class="text-[10px] font-bold text-gray-500 mb-1"><?php echo e($week['total']); ?></span>
                    <div class="w-full bg-teal-400 rounded-t" style="height: <?php echo e(max(3, round($week['total'] / $maxWeek * 100))); ?>%"></div>
                    <span class="text-[9px] text-gray-400 mt-1"><?php echo e($week['label']); ?></span>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\feedback\index.blade.php ENDPATH**/ ?>