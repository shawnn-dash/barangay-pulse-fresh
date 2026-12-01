<?php $__env->startSection('title', 'Content Overview'); ?>

<?php $__env->startSection('content'); ?>
<div class="mb-6">
    <h2 class="text-2xl font-bold text-brand-navy">Content Overview</h2>
    <p class="text-sm text-gray-500">Everything the barangays have published, across the platform. You can archive or hide inappropriate items; barangays manage their own wording.</p>
</div>

<div class="flex flex-wrap gap-2 mb-4">
    <?php $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <a href="<?php echo e(route('superadmin.content.index', array_filter(['type' => $key, 'barangay' => $barangayId]))); ?>" class="px-4 py-1.5 rounded-full text-xs font-bold <?php echo e($type === $key ? 'bg-brand-teal text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'); ?>"><?php echo e($label); ?></a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<form method="GET" action="<?php echo e(route('superadmin.content.index')); ?>" class="flex flex-wrap gap-3 mb-6">
    <input type="hidden" name="type" value="<?php echo e($type); ?>">
    <input type="text" name="q" value="<?php echo e($term); ?>" placeholder="Search..." class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm w-64">
    <select name="barangay" class="px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm">
        <option value="">All barangays</option>
        <?php $__currentLoopData = $barangays; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($b->id); ?>" <?php if((int) $barangayId === (int) $b->id): echo 'selected'; endif; ?>><?php echo e($b->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <select name="status" class="px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm">
        <option value="">Any status</option>
        <?php if($type === 'feedback'): ?>
            <option value="visible" <?php if($status === 'visible'): echo 'selected'; endif; ?>>Visible</option>
            <option value="hidden" <?php if($status === 'hidden'): echo 'selected'; endif; ?>>Hidden</option>
        <?php else: ?>
            <?php $__currentLoopData = ['draft', 'published', 'archived']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($s); ?>" <?php if($status === $s): echo 'selected'; endif; ?>><?php echo e(ucfirst($s)); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php endif; ?>
    </select>
    <button type="submit" class="bg-brand-navy text-white font-bold px-4 py-2 rounded-lg text-sm">Filter</button>
</form>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead>
            <tr class="text-left text-xs font-bold text-gray-500 uppercase"><th class="px-6 py-3"><?php echo e($type === 'feedback' ? 'Post' : 'Title'); ?></th><th class="px-6 py-3">Barangay</th><th class="px-6 py-3">Status</th><th class="px-6 py-3">Date</th><th class="px-6 py-3 text-right">Moderate</th></tr>
        </thead>
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr class="border-t border-gray-100 align-top">
                    <?php if($type === 'feedback'): ?>
                        <td class="px-6 py-3 max-w-md"><p class="font-medium"><?php echo e(\Illuminate\Support\Str::limit($r->message, 110)); ?></p><p class="text-xs text-gray-500"><?php echo e($r->typeLabel()); ?> · <?php echo e($r->author?->name); ?><?php if($r->is_anonymous): ?> (anonymous) <?php endif; ?></p></td>
                    <?php else: ?>
                        <td class="px-6 py-3 max-w-md"><p class="font-medium"><?php echo e($r->title); ?></p><p class="text-xs text-gray-500"><?php echo e($r->category); ?></p></td>
                    <?php endif; ?>
                    <td class="px-6 py-3"><?php echo e($r->barangay?->name); ?></td>
                    <td class="px-6 py-3">
                        <?php if($type === 'feedback'): ?>
                            <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo e($r->is_hidden ? 'bg-gray-200 text-gray-700' : 'bg-green-50 text-green-700'); ?>"><?php echo e($r->is_hidden ? 'Hidden' : 'Visible'); ?></span>
                            <?php if($r->open_reports_count): ?><span class="block text-xs text-red-600 font-bold mt-1"><?php echo e($r->open_reports_count); ?> report(s)</span><?php endif; ?>
                        <?php else: ?>
                            <span class="px-2 py-1 rounded-full text-xs font-bold <?php echo e($r->status === 'published' ? 'bg-green-50 text-green-700' : ($r->status === 'archived' ? 'bg-gray-200 text-gray-700' : 'bg-yellow-50 text-yellow-700')); ?>"><?php echo e(ucfirst($r->status)); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-3 text-gray-500 whitespace-nowrap"><?php echo e($r->created_at->format('M j, Y')); ?></td>
                    <td class="px-6 py-3 text-right">
                        <?php if($type === 'feedback'): ?>
                            <?php if (! ($r->is_hidden)): ?>
                                <form method="POST" action="<?php echo e(route('superadmin.content.feedback.hide', $r->id)); ?>" class="flex gap-2 justify-end" onsubmit="return confirm('Hide this post from the wall?')">
                                    <?php echo csrf_field(); ?>
                                    <input type="text" name="reason" required maxlength="255" placeholder="Reason" class="px-2 py-1 rounded border border-gray-200 text-xs w-32">
                                    <button type="submit" class="text-red-600 font-bold text-xs">Hide</button>
                                </form>
                            <?php else: ?>
                                <span class="text-xs text-gray-400"><?php echo e($r->hidden_reason); ?></span>
                            <?php endif; ?>
                        <?php elseif($r->status !== 'archived'): ?>
                            <form method="POST" action="<?php echo e(route('superadmin.content.archive', [$type, $r->id])); ?>" onsubmit="return confirm('Archive this? Residents will no longer see it.')"><?php echo csrf_field(); ?><button type="submit" class="text-red-600 font-bold text-xs">Archive</button></form>
                        <?php else: ?>
                            <span class="text-xs text-gray-400">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="5" class="px-6 py-10 text-center text-gray-500">Nothing found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<div class="mt-4"><?php echo e($records->links()); ?></div>
<?php $__errorArgs = ['reason'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-sm text-red-700 mt-4"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.superadmin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/superadmin/content/index.blade.php ENDPATH**/ ?>