<?php $__env->startSection('title', 'Admin My Profile'); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-8">
    <div class="bg-brand-navy p-8 rounded-2xl text-white shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div class="space-y-1">
            <span class="bg-teal-500/20 text-teal-300 text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-wider">Account Settings</span>
            <h2 class="text-2xl font-extrabold mt-2">My Administrator Profile</h2>
            <p class="text-xs text-gray-300">Manage your personal information and password.</p>
        </div>
        <?php echo $__env->make('partials.avatar', ['user' => $user, 'class' => 'w-16 h-16 font-extrabold text-2xl border-2 border-white'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
        <div class="xl:col-span-2 space-y-6">
            <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-6">
                <div class="flex justify-between items-center border-b border-gray-100 pb-4">
                    <h3 class="font-bold text-brand-navy text-base">Admin Details</h3>
                    <a href="<?php echo e(route('admin.profile.edit')); ?>" class="bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-4 py-2 rounded-xl text-xs shadow-sm transition">Edit Profile</a>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Full Name</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($user->name); ?></p></div>
                    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Contact Number</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($user->phone ?: '—'); ?></p></div>
                    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Role</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($user->roleLabel()); ?></p></div>
                    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Email Address</p><p class="font-bold text-brand-navy text-sm mt-0.5 break-all"><?php echo e($user->email); ?></p></div>
                    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Assigned Barangay</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($user->barangay?->name); ?></p></div>
                    <div><p class="text-[10px] font-bold text-gray-400 uppercase">Account Created</p><p class="font-bold text-brand-navy text-sm mt-0.5"><?php echo e($user->created_at->format('F j, Y')); ?></p></div>
                </div>
            </div>

            <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm space-y-4">
                <h3 class="font-bold text-brand-navy text-base">Account Security</h3>
                <div class="p-4 bg-gray-50 rounded-xl border border-gray-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div>
                        <span class="font-bold text-brand-navy text-xs">Password Management</span>
                        <p class="text-[10px] text-gray-400 mt-1">Use at least 12 characters with letters and numbers.</p>
                    </div>
                    <a href="<?php echo e(route('admin.profile.edit')); ?>#password" class="bg-brand-navy hover:bg-slate-800 text-white font-bold px-4 py-2 rounded-xl text-xs transition">Change Password</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/admin/profile.blade.php ENDPATH**/ ?>