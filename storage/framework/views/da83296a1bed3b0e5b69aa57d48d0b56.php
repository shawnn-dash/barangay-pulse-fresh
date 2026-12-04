<?php $__env->startSection('title', 'Edit Profile'); ?>
<?php $__env->startSection('breadcrumb', 'BarangayPulse / My Profile / Edit Profile'); ?>

<?php $__env->startSection('content'); ?>
<div class="mb-6">
    <h2 class="text-2xl font-extrabold text-brand-navy">Edit Profile</h2>
    <p class="text-xs text-gray-500 mt-0.5">Keep your personal information and contact details up-to-date.</p>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    <div class="xl:col-span-2 space-y-6">
        <?php echo $__env->make('partials.profile-forms', [
            'user' => $user,
            'updateRoute' => route('resident.profile.update'),
            'passwordRoute' => route('resident.profile.password'),
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <div class="space-y-6">
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm text-center space-y-3">
            <?php echo $__env->make('partials.avatar', ['user' => $user, 'class' => 'w-20 h-20 mx-auto font-bold text-3xl ring-2 ring-brand-teal/30'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <div>
                <h4 class="font-extrabold text-brand-navy text-base"><?php echo e($user->name); ?></h4>
                <p class="text-xs text-gray-500 font-medium"><?php echo e($user->roleLabel()); ?></p>
                <p class="text-[11px] text-gray-400 mt-1">📍 <?php echo e($user->purok ? $user->purok.', ' : ''); ?><?php echo e($user->barangay?->name); ?></p>
            </div>
            <div class="border-t border-gray-100 pt-4 text-xs space-y-2">
                <div class="flex justify-between items-center text-gray-500">
                    <span>Account Status</span>
                    <?php
                        $statusClass = match ($user->verification_status) {
                            'verified' => 'bg-green-100 text-green-800',
                            'needs_correction' => 'bg-red-100 text-red-800',
                            default => 'bg-amber-100 text-amber-800',
                        };
                    ?>
                    <span class="<?php echo e($statusClass); ?> font-bold px-2.5 py-0.5 rounded text-[10px] uppercase"><?php echo e($user->verificationLabel()); ?></span>
                </div>
                <div class="flex justify-between items-center text-gray-500">
                    <span>Member Since</span>
                    <span class="font-bold text-brand-navy"><?php echo e($user->created_at->format('F Y')); ?></span>
                </div>
            </div>
        </div>

        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-2">
            <div class="flex items-center gap-2 text-brand-teal font-bold text-xs"><span>🛡️</span> Your account</div>
            <p class="text-[11px] text-gray-500 leading-relaxed">
                Your information is used by your barangay to verify requests and reports. Only authorized officials of <?php echo e($user->barangay?->name ?? 'your barangay'); ?> can view your detailed contact information.
            </p>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\resident\edit-profile.blade.php ENDPATH**/ ?>