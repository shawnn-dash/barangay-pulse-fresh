<?php $__env->startSection('title', 'My Profile'); ?>
<?php $__env->startSection('header', 'Resident Profile'); ?>
<?php $__env->startSection('sub-header', 'Manage your account information'); ?>

<?php $__env->startSection('content'); ?>
<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">

    <!-- Left Column: User Card & Settings -->
    <div class="space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm text-center space-y-4">
            <?php echo $__env->make('partials.avatar', ['user' => $user, 'class' => 'w-28 h-28 mx-auto font-extrabold text-5xl border-4 border-teal-50 shadow-inner'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <div>
                <h3 class="font-extrabold text-brand-navy text-lg"><?php echo e($user->name); ?></h3>
                <span class="bg-teal-50 text-brand-teal px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider mt-1 inline-block"><?php echo e($user->roleLabel()); ?></span>
            </div>

            <div class="border-t border-gray-100 pt-4 text-left space-y-3 text-xs">
                <div class="flex items-center gap-3 text-gray-600"><span class="text-gray-400">📞</span><span class="font-bold text-brand-navy"><?php echo e($user->phone ?: 'No contact number'); ?></span></div>
                <div class="flex items-center gap-3 text-gray-600"><span class="text-gray-400">✉️</span><span class="font-bold text-brand-navy break-all"><?php echo e($user->email); ?></span></div>
                <div class="flex items-center gap-3 text-gray-600"><span class="text-gray-400">📍</span><span class="font-bold text-brand-navy"><?php echo e($user->address ?: 'No address yet'); ?><?php if($user->purok): ?>, <?php echo e($user->purok); ?><?php endif; ?></span></div>
                <div class="flex items-center gap-3 text-gray-600"><span class="text-gray-400">🎂</span><span class="font-bold text-brand-navy"><?php echo e($user->birthdate?->format('F j, Y') ?: 'No birth date yet'); ?></span></div>
            </div>

            <a href="<?php echo e(route('resident.profile.edit')); ?>" class="block w-full bg-brand-navy hover:bg-slate-800 text-white font-bold py-2.5 rounded-xl text-xs shadow-sm transition text-center">Edit Profile</a>
        </div>

        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-3">
            <h4 class="font-bold text-brand-navy text-sm mb-4">Account Settings</h4>
            <a href="<?php echo e(route('resident.profile.edit')); ?>#password" class="flex justify-between items-center p-3 rounded-xl bg-gray-50 hover:bg-gray-100 text-xs font-bold text-gray-700 transition">
                <span>Change Password</span><span>&rarr;</span>
            </a>
            <form method="POST" action="<?php echo e(route('logout')); ?>">
                <?php echo csrf_field(); ?>
                <button type="submit" class="w-full flex justify-between items-center p-3 rounded-xl bg-red-50 hover:bg-red-100 text-xs font-bold text-red-600 transition">
                    <span>Logout Session</span><span>&rarr;</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Right Column -->
    <div class="xl:col-span-2 space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-4">
            <h3 class="font-bold text-brand-navy text-base">Verification</h3>
            <?php if($user->isVerified()): ?>
                <div class="p-4 rounded-xl bg-green-50 text-green-800 text-xs">Your details have been verified by <?php echo e($user->barangay?->name ?? 'your barangay'); ?>.</div>
            <?php elseif($user->verification_status === 'needs_correction'): ?>
                <div class="p-4 rounded-xl bg-red-50 text-red-800 text-xs">
                    <p class="font-bold">Your barangay asked you to correct your details.</p>
                    <p class="mt-1"><?php echo e($user->verification_note); ?></p>
                    <a href="<?php echo e(route('resident.profile.edit')); ?>" class="inline-block mt-2 font-bold underline">Update my details</a>
                </div>
            <?php else: ?>
                <div class="p-4 rounded-xl bg-amber-50 text-amber-800 text-xs">Your details are waiting to be verified by <?php echo e($user->barangay?->name ?? 'your barangay'); ?>. Keep your address and contact number accurate to speed this up.</div>
            <?php endif; ?>
        </div>

        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-2">
            <h3 class="font-bold text-brand-navy text-base">My Activities &amp; Reports</h3>
            <p class="text-xs text-gray-400">Your event registrations and submitted reports will be listed here once those services open.</p>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/resident/profile.blade.php ENDPATH**/ ?>