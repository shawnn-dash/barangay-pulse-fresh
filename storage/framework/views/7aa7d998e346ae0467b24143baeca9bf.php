<?php $__env->startSection('title', 'Freedom Wall'); ?>
<?php $__env->startSection('header', 'Freedom Wall'); ?>
<?php $__env->startSection('sub-header', 'Share feedback with ' . (auth()->user()->barangay->name ?? 'your barangay')); ?>

<?php $__env->startSection('content'); ?>
<?php
    $me = auth()->user();
    $verified = $me->isVerified();
    $input = 'bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-brand-teal';
    // Escape first, then highlight #hashtags (never touching HTML entities such as &#039;).
    $format = fn (string $text) => preg_replace('/(?<![&\p{L}\p{N}_])#([\p{L}\p{N}_]{2,30})/u', '<span class="text-teal-600 font-bold">#$1</span>', nl2br(e($text)));
?>
<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="xl:col-span-2 space-y-6">

        
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            <?php if($verified): ?>
                <form method="POST" action="<?php echo e(route('resident.feedback.store')); ?>" class="space-y-3">
                    <?php echo csrf_field(); ?>
                    <div class="flex gap-3">
                        <div class="w-10 h-10 rounded-full bg-brand-teal text-white flex items-center justify-center font-bold shrink-0"><?php echo e($me->initial()); ?></div>
                        <textarea name="message" rows="3" required minlength="3" maxlength="1000" placeholder="What's on your mind, <?php echo e(\Illuminate\Support\Str::of($me->name)->before(' ')); ?>? Use #hashtags to start a topic." class="w-full bg-gray-50 border border-gray-200 rounded-xl p-3 text-sm outline-none focus:ring-2 focus:ring-brand-teal"><?php echo e(old('message')); ?></textarea>
                    </div>
                    <?php $__errorArgs = ['message'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    <div class="flex flex-wrap items-center gap-3 justify-between">
                        <div class="flex flex-wrap items-center gap-3">
                            <select name="type" class="<?php echo e($input); ?>" aria-label="Type of post"><?php $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($key); ?>" <?php if(old('type', 'feedback') === $key): echo 'selected'; endif; ?>><?php echo e($label); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                            <select name="rating" class="<?php echo e($input); ?>" aria-label="Rating"><option value="">No rating</option><?php for($i = 5; $i >= 1; $i--): ?><option value="<?php echo e($i); ?>" <?php if((string) old('rating') === (string) $i): echo 'selected'; endif; ?>><?php echo e(str_repeat('★', $i)); ?></option><?php endfor; ?></select>
                            <label class="flex items-center gap-1.5 text-xs font-bold text-gray-600"><input type="checkbox" name="is_anonymous" value="1" <?php if(old('is_anonymous')): echo 'checked'; endif; ?> class="rounded border-gray-300 text-brand-teal"> Post anonymously</label>
                        </div>
                        <button type="submit" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-6 py-2 rounded-xl text-xs shadow-sm transition">Post Feedback</button>
                    </div>
                    <?php $__errorArgs = ['type'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    <?php $__errorArgs = ['rating'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </form>
            <?php else: ?>
                <p class="text-sm text-amber-700">You can post, reply and react once your barangay has verified your account. You can read everything on the wall in the meantime.</p>
            <?php endif; ?>
        </div>

        
        <div class="flex flex-wrap items-center gap-2">
            <?php $__currentLoopData = ['' => 'All'] + $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route('resident.feedback.index', array_filter(['type' => $key, 'q' => $term]))); ?>" class="px-4 py-1.5 rounded-full text-xs font-bold transition <?php echo e($type === (string) $key ? 'bg-brand-teal text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'); ?>"><?php echo e($label); ?></a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <form method="GET" action="<?php echo e(route('resident.feedback.index')); ?>" class="ml-auto flex gap-2">
                <?php if($type !== ''): ?><input type="hidden" name="type" value="<?php echo e($type); ?>"><?php endif; ?>
                <input type="text" name="q" value="<?php echo e($term); ?>" placeholder="Search the wall..." class="<?php echo e($input); ?> w-48">
                <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2 rounded-xl text-xs">Search</button>
            </form>
        </div>

        
        <?php $__empty_1 = true; $__currentLoopData = $posts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $post): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php $mine = (int) $post->user_id === (int) $me->id; ?>
            <article id="post-<?php echo e($post->id); ?>" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex gap-3">
                        <div class="w-10 h-10 rounded-full <?php echo e(($post->is_anonymous && ! $mine) ? 'bg-gray-300' : 'bg-brand-teal'); ?> text-white flex items-center justify-center font-bold shrink-0"><?php echo e(($post->is_anonymous && ! $mine) ? '?' : $post->author?->initial()); ?></div>
                        <div>
                            <p class="font-bold text-gray-900 text-sm"><?php echo e($post->authorLabel($me)); ?></p>
                            <p class="text-[11px] text-gray-400"><?php echo e($post->created_at->diffForHumans()); ?><?php if(! $post->is_anonymous && $post->author?->purok): ?> · <?php echo e($post->author->purok); ?><?php endif; ?></p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="bg-teal-50 text-teal-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase"><?php echo e($post->typeLabel()); ?></span>
                        <?php if($post->status): ?>
                            <span class="<?php echo e($post->status === 'resolved' ? 'bg-green-50 text-green-700' : ($post->status === 'in_review' ? 'bg-blue-50 text-blue-700' : 'bg-yellow-50 text-yellow-700')); ?> text-[10px] font-bold px-2.5 py-0.5 rounded-full"><?php echo e(ucwords(str_replace('_', ' ', $post->status))); ?></span>
                        <?php endif; ?>
                        <details class="relative">
                            <summary class="list-none cursor-pointer text-gray-400 hover:text-gray-600 font-bold px-2" aria-label="More options">•••</summary>
                            <div class="absolute right-0 mt-1 w-64 bg-white border border-gray-100 rounded-xl shadow-lg p-3 z-10 space-y-3 text-xs">
                                <?php if($mine): ?>
                                    <?php if($post->isEditable()): ?>
                                        <form method="POST" action="<?php echo e(route('resident.feedback.update', $post->id)); ?>" class="space-y-2">
                                            <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
                                            <textarea name="message" rows="3" required minlength="3" maxlength="1000" class="w-full bg-gray-50 border border-gray-200 rounded-lg p-2 text-xs"><?php echo e($post->message); ?></textarea>
                                            <label class="flex items-center gap-1.5 font-bold text-gray-600"><input type="checkbox" name="is_anonymous" value="1" <?php if($post->is_anonymous): echo 'checked'; endif; ?> class="rounded border-gray-300"> Anonymous</label>
                                            <button type="submit" class="w-full bg-brand-teal text-white font-bold py-1.5 rounded-lg">Save edit</button>
                                        </form>
                                    <?php else: ?>
                                        <p class="text-gray-400">Locked: it has a reply or was resolved.</p>
                                    <?php endif; ?>
                                    <form method="POST" action="<?php echo e(route('resident.feedback.destroy', $post->id)); ?>" onsubmit="return confirm('Delete this post?')"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button type="submit" class="w-full text-red-600 font-bold py-1.5 border border-red-100 rounded-lg hover:bg-red-50">Delete post</button></form>
                                <?php else: ?>
                                    <form method="POST" action="<?php echo e(route('resident.feedback.report', $post->id)); ?>" class="space-y-2">
                                        <?php echo csrf_field(); ?>
                                        <label class="block font-bold text-gray-600">Report this post</label>
                                        <input type="text" name="reason" required maxlength="255" placeholder="What is wrong with it?" class="w-full bg-gray-50 border border-gray-200 rounded-lg p-2 text-xs">
                                        <button type="submit" class="w-full text-red-600 font-bold py-1.5 border border-red-100 rounded-lg hover:bg-red-50">Report</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </details>
                    </div>
                </div>

                <?php if($post->rating): ?><p class="text-amber-500 text-sm tracking-wide" aria-label="<?php echo e($post->rating); ?> out of 5"><?php echo e(str_repeat('★', $post->rating)); ?><span class="text-gray-300"><?php echo e(str_repeat('★', 5 - $post->rating)); ?></span></p><?php endif; ?>
                <div class="text-sm text-gray-700 leading-relaxed"><?php echo $format($post->message); ?></div>

                <div class="flex items-center gap-5 pt-2 border-t border-gray-50 text-xs font-bold text-gray-500">
                    <form method="POST" action="<?php echo e(route('resident.feedback.like', $post->id)); ?>"><?php echo csrf_field(); ?><button type="submit" class="flex items-center gap-1.5 <?php echo e($post->liked_by_me ? 'text-red-500' : 'hover:text-red-500'); ?>"><?php echo e($post->liked_by_me ? '❤️' : '🤍'); ?> <?php echo e($post->likes_count); ?> <?php echo e(\Illuminate\Support\Str::plural('Like', $post->likes_count)); ?></button></form>
                    <span>💬 <?php echo e($post->replies_count); ?> <?php echo e(\Illuminate\Support\Str::plural('Reply', $post->replies_count)); ?></span>
                </div>

                <?php if($post->replies->isNotEmpty()): ?>
                    <div class="space-y-3 pl-4 border-l-2 border-gray-100">
                        <?php $__currentLoopData = $post->replies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reply): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="text-xs">
                                <p class="font-bold text-gray-900">
                                    <?php if($reply->is_official): ?><span class="bg-teal-600 text-white text-[9px] font-extrabold px-2 py-0.5 rounded mr-1">BARANGAY OFFICIAL</span>Official reply
                                    <?php else: ?><?php echo e($reply->author?->name ?? 'Resident'); ?><?php endif; ?>
                                    <span class="font-normal text-gray-400"> · <?php echo e($reply->created_at->diffForHumans()); ?></span>
                                </p>
                                <p class="text-gray-700 mt-0.5"><?php echo nl2br(e($reply->body)); ?></p>
                                <?php if((int) $reply->user_id === (int) $me->id): ?>
                                    <form method="POST" action="<?php echo e(route('resident.feedback.replies.destroy', [$post->id, $reply->id])); ?>" onsubmit="return confirm('Remove your reply?')" class="mt-1"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button type="submit" class="text-[10px] font-bold text-red-500 hover:underline">Remove</button></form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>

                <?php if($verified): ?>
                    <form method="POST" action="<?php echo e(route('resident.feedback.reply', $post->id)); ?>" class="flex gap-2">
                        <?php echo csrf_field(); ?>
                        <input type="text" name="body" required maxlength="500" placeholder="Write a reply..." class="flex-1 bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs outline-none focus:ring-2 focus:ring-brand-teal">
                        <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2 rounded-xl text-xs">Reply</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <div class="bg-white p-12 rounded-2xl border border-gray-100 text-center text-gray-400 text-sm">Nothing on the wall yet. Be the first to post.</div>
        <?php endif; ?>

        <div><?php echo e($posts->links()); ?></div>
        <?php $__errorArgs = ['body'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <?php $__errorArgs = ['reason'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    
    <div class="space-y-6">
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
            <h3 class="font-bold text-gray-900 text-sm mb-3">Wall Rules</h3>
            <ul class="text-xs text-gray-500 space-y-2 leading-relaxed list-disc pl-4">
                <li>Be respectful. No bullying, hate or personal attacks.</li>
                <li>No spam, advertising or false information.</li>
                <li>Anonymous posts are hidden from neighbours, but barangay admins can see who wrote them.</li>
                <li>Use "Report" on posts that break the rules.</li>
            </ul>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
            <h3 class="font-bold text-gray-900 text-sm mb-3">Popular Topics</h3>
            <?php $__empty_1 = true; $__currentLoopData = $topics; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tag => $count): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <a href="<?php echo e(route('resident.feedback.index', ['q' => '#'.$tag])); ?>" class="flex justify-between items-center py-1.5 text-xs hover:bg-gray-50 rounded-lg px-2"><span class="font-bold text-teal-600">#<?php echo e($tag); ?></span><span class="text-gray-400"><?php echo e($count); ?> <?php echo e(\Illuminate\Support\Str::plural('post', $count)); ?></span></a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="text-xs text-gray-400">No topics yet. Add a #hashtag to your post to start one.</p>
            <?php endif; ?>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
            <h3 class="font-bold text-gray-900 text-sm mb-3">Active Neighbors</h3>
            <?php $__empty_1 = true; $__currentLoopData = $neighbors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="flex items-center gap-3 py-2">
                    <div class="w-8 h-8 rounded-full bg-brand-teal text-white flex items-center justify-center text-xs font-bold"><?php echo e($n->author?->initial()); ?></div>
                    <div class="text-xs"><p class="font-bold text-gray-900"><?php echo e($n->author?->name); ?></p><p class="text-[10px] text-gray-400"><?php echo e($n->total); ?> <?php echo e(\Illuminate\Support\Str::plural('post', $n->total)); ?> this week</p></div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="text-xs text-gray-400">Nobody has posted this week yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\resident\feedback\index.blade.php ENDPATH**/ ?>