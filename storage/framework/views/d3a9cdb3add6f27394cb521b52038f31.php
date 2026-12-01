<?php $__env->startSection('title', $activity->title); ?>
<?php $__env->startSection('header', 'Barangay Activities'); ?>
<?php $__env->startSection('sub-header', $activity->category); ?>

<?php $__env->startSection('content'); ?>
<?php
    $joined = $registration && in_array($registration->status, \App\Models\ActivityRegistration::ACTIVE, true);
    $verified = auth()->user()->isVerified();
?>
<div class="max-w-4xl">
    <a href="<?php echo e(route('resident.activities.index')); ?>" class="text-xs font-bold text-brand-teal">&larr; All activities</a>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mt-4">
        <article class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <?php if($activity->hasBanner()): ?><img src="<?php echo e($activity->bannerUrl()); ?>" alt="" class="w-full max-h-72 object-cover"><?php endif; ?>
            <div class="p-8 space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="bg-teal-50 text-teal-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase"><?php echo e($activity->category); ?></span>
                    <?php if($activity->participation === 'youth'): ?><span class="bg-purple-50 text-purple-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full">Youth / SK members</span><?php endif; ?>
                    <?php if($activity->isCancelled()): ?><span class="bg-red-600 text-white text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">CANCELLED</span><?php endif; ?>
                </div>
                <h1 class="text-2xl font-extrabold text-brand-navy"><?php echo e($activity->title); ?></h1>
                <?php if($activity->isCancelled()): ?><div class="p-3 rounded-xl bg-red-50 text-red-800 text-xs"><strong>This event was cancelled:</strong> <?php echo e($activity->cancellation_reason); ?></div><?php endif; ?>
                <div class="text-sm text-gray-700 leading-relaxed"><?php echo nl2br(e($activity->description)); ?></div>
            </div>
        </article>

        <aside class="space-y-4">
            <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm space-y-3 text-xs">
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">When</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($activity->starts_at->format('l, F j, Y')); ?></p><p class="text-gray-500"><?php echo e($activity->starts_at->format('g:i A')); ?><?php if($activity->ends_at): ?> – <?php echo e($activity->ends_at->format('g:i A')); ?><?php if(! $activity->ends_at->isSameDay($activity->starts_at)): ?> (<?php echo e($activity->ends_at->format('M j')); ?>)<?php endif; ?> <?php endif; ?></p></div>
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">Venue</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($activity->venue); ?></p></div>
                <div><p class="text-[10px] font-bold text-gray-400 uppercase">Places</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($activity->taken_count); ?><?php if($activity->capacity): ?> of <?php echo e($activity->capacity); ?> taken <?php else: ?> registered <?php endif; ?></p></div>
            </div>

            <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm space-y-3">
                <?php if($joined): ?>
                    <div class="p-3 rounded-xl bg-green-50 text-green-800 text-xs"><p class="font-bold">✓ You are registered</p><p class="mt-0.5">Reference <span class="select-all font-bold"><?php echo e($registration->reference_no); ?></span><?php if($registration->status !== 'registered'): ?> · <?php echo e(ucfirst($registration->status)); ?><?php endif; ?></p></div>
                    <?php if($registration->status === 'registered' && ! $activity->hasStarted()): ?>
                        <form method="POST" action="<?php echo e(route('resident.activities.unregister', $activity->id)); ?>" onsubmit="return confirm('Cancel your registration?')"><?php echo csrf_field(); ?><button type="submit" class="w-full border border-red-200 text-red-600 hover:bg-red-50 font-bold py-2.5 rounded-xl text-xs transition">Cancel my registration</button></form>
                    <?php endif; ?>
                <?php elseif($activity->isCancelled()): ?>
                    <p class="text-xs text-gray-500">Registration is closed because the event was cancelled.</p>
                <?php elseif($activity->hasStarted()): ?>
                    <p class="text-xs text-gray-500">Registration is closed because the event has already started.</p>
                <?php elseif($activity->isFull()): ?>
                    <p class="text-xs text-gray-500">Sorry, this event is full.</p>
                <?php elseif(! $verified): ?>
                    <p class="text-xs text-amber-700">You can register once your barangay has verified your account.</p>
                <?php else: ?>
                    <form method="POST" action="<?php echo e(route('resident.activities.register', $activity->id)); ?>"><?php echo csrf_field(); ?><button type="submit" class="w-full bg-brand-teal hover:bg-brand-tealHover text-white font-bold py-3 rounded-xl text-xs shadow-sm transition">Register for this event</button></form>
                <?php endif; ?>
                <a href="<?php echo e(route('resident.transactions', ['type' => 'event'])); ?>" class="block text-center text-[11px] font-bold text-teal-600">My event registrations</a>
            </div>
        </aside>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/resident/activities/show.blade.php ENDPATH**/ ?>