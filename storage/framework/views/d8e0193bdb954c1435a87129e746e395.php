<?php $__env->startSection('title', $req->subject); ?>

<?php $__env->startSection('content'); ?>
<?php $iAmSender = $req->isSender($me); ?>
<div class="space-y-6">
    <a href="<?php echo e(route('admin.coordination.index', ['tab' => $iAmSender ? 'outgoing' : 'incoming', 'status' => 'all'])); ?>" class="text-xs font-bold text-brand-teal hover:underline">&larr; Inter-Barangay</a>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">

            <!-- Request -->
            <div class="bg-surface-card rounded-2xl border border-gray-100 shadow-sm p-6">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider"><?php echo e($req->reference_no); ?> · <?php echo e(\App\Models\CoordinationRequest::TYPES[$req->type] ?? $req->type); ?></p>
                        <h2 class="text-xl font-extrabold text-brand-navy mt-1"><?php echo e($req->subject); ?></h2>
                        <p class="text-xs text-gray-500 mt-1">
                            <?php echo e($iAmSender ? 'Sent to' : 'Received from'); ?>

                            <a href="<?php echo e(route('admin.network.show', $counterpart->id)); ?>" class="font-bold text-brand-teal hover:underline"><?php echo e($counterpart->name); ?></a>
                            · <?php echo e($req->created_at->format('M j, Y g:i A')); ?> · by <?php echo e($req->creator?->name); ?> (<?php echo e($req->fromBarangay->name); ?>)
                        </p>
                    </div>
                    <div class="flex flex-col items-end gap-1.5 shrink-0">
                        <?php echo $__env->make('admin.coordination._status', ['status' => $req->status], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <?php if($req->priority === 'urgent'): ?><span class="text-[10px] font-bold bg-red-100 text-red-700 px-2 py-0.5 rounded-full uppercase">Urgent</span><?php endif; ?>
                    </div>
                </div>
                <div class="mt-5 text-sm text-gray-700 leading-relaxed whitespace-pre-line break-words"><?php echo e($req->body); ?></div>
            </div>

            <!-- Conversation -->
            <div class="bg-surface-card rounded-2xl border border-gray-100 shadow-sm p-6">
                <h3 class="font-bold text-brand-navy mb-4">Conversation</h3>
                <div class="space-y-4">
                    <?php $__empty_1 = true; $__currentLoopData = $req->messages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php if($m->is_system): ?>
                            <p class="text-center text-[11px] text-gray-400"><span class="bg-gray-100 rounded-full px-3 py-1"><?php echo e($m->body); ?> · <?php echo e($m->created_at->format('M j, g:i A')); ?></span></p>
                        <?php else: ?>
                            <?php $mine = $m->barangay_id === $me; ?>
                            <div class="flex <?php echo e($mine ? 'justify-end' : 'justify-start'); ?>">
                                <div class="max-w-[85%] rounded-2xl px-4 py-3 <?php echo e($mine ? 'bg-brand-teal text-white rounded-br-sm' : 'bg-gray-100 text-gray-800 rounded-bl-sm'); ?>">
                                    <p class="text-sm whitespace-pre-line break-words"><?php echo e($m->body); ?></p>
                                    <p class="text-[10px] mt-1.5 <?php echo e($mine ? 'text-teal-100' : 'text-gray-400'); ?>"><?php echo e($m->author?->name); ?> · <?php echo e($m->barangay?->name); ?> · <?php echo e($m->created_at->format('M j, g:i A')); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <p class="text-sm text-gray-400 text-center py-4">No replies yet.</p>
                    <?php endif; ?>
                    <span id="latest"></span>
                </div>

                <?php if($canMessage): ?>
                    <form method="POST" action="<?php echo e(route('admin.coordination.message', $req->id)); ?>" class="mt-6 border-t border-gray-100 pt-5"
                          onsubmit="var b=this.querySelector('[data-send]'); b.disabled=true; b.textContent='Sending…';">
                        <?php echo csrf_field(); ?>
                        <label for="body" class="block text-sm font-bold text-brand-navy mb-1">Write a reply</label>
                        <textarea id="body" name="body" rows="3" maxlength="2000" required class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-teal"><?php echo e(old('body')); ?></textarea>
                        <?php $__errorArgs = ['body'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-600 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        <div class="flex justify-end mt-3"><button data-send class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold text-sm px-5 py-2 rounded-xl disabled:opacity-60">Send reply</button></div>
                    </form>
                <?php else: ?>
                    <p class="mt-6 border-t border-gray-100 pt-5 text-sm text-gray-400 text-center">
                        <?php echo e($req->isOpen() ? 'One of the barangays is no longer active, so this conversation is read-only.' : 'This request is '.$req->status.', so the conversation is closed.'); ?>

                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Side -->
        <div class="space-y-6">
            <?php if($req->needsReplyFrom($me)): ?>
                <div class="bg-red-50 border border-red-200 rounded-2xl p-5">
                    <p class="text-sm font-bold text-red-800"><?php echo e($req->status === 'pending' && ! $iAmSender ? 'This request is waiting for your decision.' : 'The last word was theirs. A reply is due.'); ?></p>
                </div>
            <?php endif; ?>

            <?php if(collect($can)->contains(true)): ?>
                <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
                    <h3 class="font-bold text-brand-navy mb-4">Actions</h3>
                    <form method="POST" id="action-form" class="space-y-3">
                        <?php echo csrf_field(); ?>
                        <label for="note" class="block text-xs font-bold text-gray-500">Optional note (sent with the action)</label>
                        <textarea id="note" name="note" rows="2" maxlength="500" class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-teal"></textarea>
                        <?php $__errorArgs = ['note'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-600"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        <div class="grid grid-cols-2 gap-2">
                            <?php $__currentLoopData = [
                                'accept' => ['Accept', 'bg-brand-teal hover:bg-brand-tealHover text-white'],
                                'decline' => ['Decline', 'bg-red-600 hover:bg-red-700 text-white'],
                                'complete' => ['Mark completed', 'bg-brand-navy hover:opacity-90 text-white'],
                                'cancel' => ['Cancel request', 'bg-gray-100 hover:bg-gray-200 text-gray-700'],
                            ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $action => [$label, $classes]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php if($can[$action]): ?>
                                    <button type="submit" formaction="<?php echo e(route('admin.coordination.transition', [$req->id, $action])); ?>"
                                            <?php if(in_array($action, ['decline', 'cancel'])): ?> onclick="return confirm('<?php echo e($action === 'decline' ? 'Decline this request?' : 'Cancel this request?'); ?>')" <?php endif; ?>
                                            class="<?php echo e($classes); ?> font-bold text-xs py-2.5 rounded-xl transition col-span-2 sm:col-span-1"><?php echo e($label); ?></button>
                                <?php endif; ?>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
                <h3 class="font-bold text-brand-navy mb-4">Details</h3>
                <dl class="space-y-3 text-sm">
                    <div><dt class="text-[10px] font-bold text-gray-400 uppercase">From</dt><dd class="text-gray-700"><?php echo e($req->fromBarangay->name); ?></dd></div>
                    <div><dt class="text-[10px] font-bold text-gray-400 uppercase">To</dt><dd class="text-gray-700"><?php echo e($req->toBarangay->name); ?></dd></div>
                    <div><dt class="text-[10px] font-bold text-gray-400 uppercase">Status</dt><dd class="text-gray-700"><?php echo e(ucfirst($req->status)); ?><?php if($req->responder): ?> · by <?php echo e($req->responder->name); ?><?php endif; ?></dd></div>
                    <?php if($req->responded_at): ?><div><dt class="text-[10px] font-bold text-gray-400 uppercase">Responded</dt><dd class="text-gray-700"><?php echo e($req->responded_at->format('M j, Y g:i A')); ?></dd></div><?php endif; ?>
                    <?php if($req->closed_at): ?><div><dt class="text-[10px] font-bold text-gray-400 uppercase">Closed</dt><dd class="text-gray-700"><?php echo e($req->closed_at->format('M j, Y g:i A')); ?></dd></div><?php endif; ?>
                </dl>
                <a href="<?php echo e(route('admin.network.show', $counterpart->id)); ?>" class="block text-center mt-5 bg-gray-100 hover:bg-gray-200 text-brand-navy font-bold text-xs py-2.5 rounded-xl transition">View <?php echo e($counterpart->name); ?></a>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\coordination\show.blade.php ENDPATH**/ ?>