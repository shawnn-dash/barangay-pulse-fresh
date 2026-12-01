<?php $__env->startSection('title', 'Feedback'); ?>

<?php $__env->startSection('content'); ?>
<?php $openReports = $post->reports->whereNull('resolved_at'); ?>
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <div class="text-[11px] font-bold text-brand-teal mb-1">BarangayPulse / Feedback / #<?php echo e($post->id); ?></div>
        <h2 class="text-2xl font-extrabold text-brand-navy"><?php echo e($post->typeLabel()); ?> from <?php echo e($post->author?->name ?? 'a resident'); ?></h2>
    </div>
    <a href="<?php echo e(route('admin.feedback.index')); ?>" class="bg-surface-card border border-gray-200 hover:bg-gray-50 text-brand-navy font-bold px-4 py-2 rounded-xl text-xs transition">&larr; Back to feedback</a>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="xl:col-span-2 space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-100">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-full bg-brand-teal text-white flex items-center justify-center font-bold"><?php echo e($post->author?->initial()); ?></div>
                    <div>
                        <p class="font-bold text-brand-navy text-sm"><?php echo e($post->author?->name); ?><?php if($post->is_anonymous): ?> <span class="text-[10px] font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded">ANONYMOUS TO RESIDENTS</span><?php endif; ?></p>
                        <p class="text-[11px] text-gray-400"><?php echo e($post->author?->phone ?: 'No phone'); ?><?php if($post->author?->purok): ?> · <?php echo e($post->author->purok); ?><?php endif; ?> · <?php echo e($post->created_at->format('M j, Y g:i A')); ?></p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <?php if($post->is_hidden): ?><span class="bg-gray-200 text-gray-700 text-xs font-bold px-3 py-1 rounded-full">Hidden</span><?php endif; ?>
                    <?php if($post->status): ?><span class="bg-yellow-50 text-yellow-700 text-xs font-bold px-3 py-1 rounded-full"><?php echo e(ucwords(str_replace('_', ' ', $post->status))); ?></span><?php endif; ?>
                </div>
            </div>
            <?php if($post->rating): ?><p class="text-amber-500 text-lg"><?php echo e(str_repeat('★', $post->rating)); ?><span class="text-gray-300"><?php echo e(str_repeat('★', 5 - $post->rating)); ?></span></p><?php endif; ?>
            <p class="text-sm text-gray-700 leading-relaxed"><?php echo nl2br(e($post->message)); ?></p>
            <p class="text-[11px] text-gray-400">❤️ <?php echo e($post->likes_count); ?> <?php echo e(\Illuminate\Support\Str::plural('like', $post->likes_count)); ?></p>
            <?php if($post->is_hidden): ?><div class="p-3 rounded-xl bg-gray-50 text-xs text-gray-600"><strong>Hidden:</strong> <?php echo e($post->hidden_reason); ?></div><?php endif; ?>
        </div>

        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-4">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Replies</h3>
            <?php $__empty_1 = true; $__currentLoopData = $post->replies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reply): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="flex justify-between gap-3 text-xs p-3 rounded-xl <?php echo e($reply->is_official ? 'bg-teal-50' : 'bg-gray-50'); ?>">
                    <div>
                        <p class="font-bold text-brand-navy"><?php echo e($reply->author?->name); ?> <?php if($reply->is_official): ?><span class="bg-teal-600 text-white text-[9px] font-extrabold px-2 py-0.5 rounded">OFFICIAL</span><?php endif; ?> <span class="font-normal text-gray-400">· <?php echo e($reply->created_at->format('M j, g:i A')); ?></span></p>
                        <p class="text-gray-700 mt-1"><?php echo nl2br(e($reply->body)); ?></p>
                    </div>
                    <form method="POST" action="<?php echo e(route('admin.feedback.replies.destroy', [$post->id, $reply->id])); ?>" onsubmit="return confirm('Remove this reply?')"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button type="submit" class="text-[10px] font-bold text-red-500 hover:underline">Remove</button></form>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="text-xs text-gray-400">No replies yet.</p>
            <?php endif; ?>

            <form method="POST" action="<?php echo e(route('admin.feedback.reply', $post->id)); ?>" class="space-y-2 pt-2 border-t border-gray-100">
                <?php echo csrf_field(); ?>
                <label for="body" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Official reply</label>
                <textarea name="body" id="body" rows="3" required maxlength="1000" class="w-full bg-gray-50 border border-gray-200 text-xs text-gray-700 rounded-xl p-3 outline-none focus:ring-2 focus:ring-brand-teal"><?php echo e(old('body')); ?></textarea>
                <?php $__errorArgs = ['body'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                <button type="submit" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-5 py-2 rounded-xl text-xs shadow-sm transition">Post Official Reply</button>
            </form>
        </div>
    </div>

    <div class="space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-3">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Status</h3>
            <?php if($post->isTracked()): ?>
                <form method="POST" action="<?php echo e(route('admin.feedback.status', $post->id)); ?>" class="flex gap-2">
                    <?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?>
                    <select name="status" class="flex-1 bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl p-2.5 outline-none"><?php $__currentLoopData = \App\Models\FeedbackPost::STATUSES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($s); ?>" <?php if($post->status === $s): echo 'selected'; endif; ?>><?php echo e(ucwords(str_replace('_', ' ', $s))); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                    <button type="submit" class="bg-brand-navy text-white font-bold px-4 rounded-xl text-xs">Save</button>
                </form>
                <?php $__errorArgs = ['status'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            <?php else: ?>
                <p class="text-xs text-gray-500">Only concerns and suggestions are tracked by status.</p>
            <?php endif; ?>
        </div>

        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-3">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Reports (<?php echo e($openReports->count()); ?> open)</h3>
            <?php $__empty_1 = true; $__currentLoopData = $post->reports; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $report): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="text-xs p-2 rounded-lg <?php echo e($report->resolved_at ? 'bg-gray-50 text-gray-400' : 'bg-red-50 text-red-800'); ?>"><p class="font-bold"><?php echo e($report->reporter?->name); ?></p><p><?php echo e($report->reason); ?></p></div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="text-xs text-gray-400">Nobody has reported this post.</p>
            <?php endif; ?>
            <?php if($openReports->isNotEmpty()): ?>
                <form method="POST" action="<?php echo e(route('admin.feedback.dismiss', $post->id)); ?>"><?php echo csrf_field(); ?><button type="submit" class="w-full border border-gray-200 text-gray-700 hover:bg-gray-50 font-bold py-2 rounded-xl text-xs transition">Dismiss reports (keep post)</button></form>
            <?php endif; ?>
        </div>

        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-3">
            <h3 class="font-bold text-brand-navy text-sm uppercase tracking-wider">Moderation</h3>
            <?php if($post->is_hidden): ?>
                <form method="POST" action="<?php echo e(route('admin.feedback.unhide', $post->id)); ?>"><?php echo csrf_field(); ?><button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2 rounded-xl text-xs transition">Restore to the wall</button></form>
            <?php else: ?>
                <form method="POST" action="<?php echo e(route('admin.feedback.hide', $post->id)); ?>" class="space-y-2" onsubmit="return confirm('Hide this post from the wall?')">
                    <?php echo csrf_field(); ?>
                    <input type="text" name="reason" required maxlength="255" placeholder="Reason for hiding" value="<?php echo e(old('reason')); ?>" class="w-full bg-gray-50 border border-gray-200 text-xs rounded-xl p-2.5 outline-none">
                    <?php $__errorArgs = ['reason'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    <button type="submit" class="w-full border border-red-200 text-red-600 hover:bg-red-50 font-bold py-2 rounded-xl text-xs transition">Hide from the wall</button>
                </form>
            <?php endif; ?>
            <p class="text-[10px] text-gray-400">Hidden posts are kept for your records. Nothing is permanently deleted.</p>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/admin/feedback/show.blade.php ENDPATH**/ ?>