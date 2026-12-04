<?php $__env->startSection('title', 'New Request'); ?>

<?php $__env->startSection('content'); ?>
<div class="max-w-3xl space-y-6">
    <a href="<?php echo e(route('admin.coordination.index')); ?>" class="text-xs font-bold text-brand-teal hover:underline">&larr; Inter-Barangay</a>

    <div>
        <h2 class="text-2xl font-extrabold text-brand-navy">New Request</h2>
        <p class="text-sm text-gray-500">Your request goes to the admins of the barangay you choose. Do not include residents' private details.</p>
    </div>

    <?php if($barangays->isEmpty()): ?>
        <div class="bg-surface-card rounded-2xl border border-gray-100 p-10 text-center">
            <p class="font-bold text-brand-navy">There is no other active barangay to write to yet.</p>
        </div>
    <?php else: ?>
        <form method="POST" action="<?php echo e(route('admin.coordination.store')); ?>" class="bg-surface-card rounded-2xl border border-gray-100 shadow-sm p-6 space-y-5" onsubmit="var b=this.querySelector('[data-send]'); b.disabled=true; b.textContent='Sending…';">
            <?php echo csrf_field(); ?>

            <?php if($errors->any()): ?>
                <div class="p-3 rounded bg-red-50 text-red-700 text-sm" role="alert">Please fix the highlighted fields.</div>
            <?php endif; ?>

            <div>
                <label for="to_barangay_id" class="block text-sm font-bold text-brand-navy mb-1">To barangay</label>
                <select id="to_barangay_id" name="to_barangay_id" required class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-teal">
                    <option value="">Select a barangay</option>
                    <?php $__currentLoopData = $barangays; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($b->id); ?>" <?php if((int) old('to_barangay_id', $selected) === $b->id): echo 'selected'; endif; ?>><?php echo e($b->name); ?> (<?php echo e($b->municipality); ?>)</option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <?php $__errorArgs = ['to_barangay_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-600 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="type" class="block text-sm font-bold text-brand-navy mb-1">Type of request</label>
                    <select id="type" name="type" required class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-teal">
                        <?php $__currentLoopData = \App\Models\CoordinationRequest::TYPES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($key); ?>" <?php if(old('type', 'information') === $key): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <?php $__errorArgs = ['type'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-600 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div>
                    <label for="priority" class="block text-sm font-bold text-brand-navy mb-1">Priority</label>
                    <select id="priority" name="priority" required class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-teal">
                        <?php $__currentLoopData = \App\Models\CoordinationRequest::PRIORITIES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($key); ?>" <?php if(old('priority', 'normal') === $key): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <?php $__errorArgs = ['priority'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-600 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
            </div>

            <div>
                <label for="subject" class="block text-sm font-bold text-brand-navy mb-1">Subject</label>
                <input id="subject" name="subject" type="text" value="<?php echo e(old('subject')); ?>" maxlength="150" required placeholder="e.g. Borrow the water truck for Saturday"
                       class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-teal">
                <?php $__errorArgs = ['subject'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-600 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <div>
                <label for="body" class="block text-sm font-bold text-brand-navy mb-1">Details</label>
                <textarea id="body" name="body" rows="6" maxlength="3000" required placeholder="What do you need, when, and how can they reach you?"
                          class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-teal"><?php echo e(old('body')); ?></textarea>
                <?php $__errorArgs = ['body'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-600 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <div class="flex gap-3 justify-end">
                <a href="<?php echo e(route('admin.coordination.index')); ?>" class="px-5 py-2.5 text-sm font-bold text-gray-500 hover:text-gray-700">Cancel</a>
                <button data-send type="submit" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold text-sm px-6 py-2.5 rounded-xl shadow-sm transition disabled:opacity-60">Send request</button>
            </div>
        </form>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\coordination\create.blade.php ENDPATH**/ ?>