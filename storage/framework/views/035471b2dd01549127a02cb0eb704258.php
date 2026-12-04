
<?php if($user->avatar_path): ?>
    <img src="<?php echo e($user->avatarUrl()); ?>" alt="" class="rounded-full object-cover <?php echo e($class); ?>" loading="lazy">
<?php else: ?>
    <div class="rounded-full bg-brand-teal text-white flex items-center justify-center <?php echo e($class); ?>" aria-hidden="true"><?php echo e($user->initial()); ?></div>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/partials/avatar.blade.php ENDPATH**/ ?>