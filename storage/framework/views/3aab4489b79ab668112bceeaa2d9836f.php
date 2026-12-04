<?php $__env->startSection('title', 'Barangay Services'); ?>
<?php $__env->startSection('header', 'Barangay Services'); ?>
<?php $__env->startSection('sub-header', 'Barangay: ' . (auth()->user()->barangay->name ?? '')); ?>
<?php $__env->startSection('content'); ?>
<?php
    $cards = [];
    foreach (\App\Support\ServiceCatalog::TYPES as $key => $service) {
        $cards[] = [$service['icon'], $service['label'], route('resident.service-requests.create', ['type' => $key])];
    }
    $cards[] = ['⚕️', 'Health Appointment', route('resident.health.create')];
    $cards[] = ['⚖️', 'Blotter Submission', route('resident.blotter.create')];
    $cards[] = ['📢', 'Community Report', route('resident.reports.create')];
?>

<?php if (! (auth()->user()->isVerified())): ?>
    <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm">
        You can submit requests once your barangay has verified your account. Until then you can complete your details in <a href="<?php echo e(route('resident.profile.edit')); ?>" class="font-bold underline">My Profile</a>.
    </div>
<?php endif; ?>

<div class="mb-6 flex justify-between items-center">
    <h3 class="text-xl font-bold text-gray-800">Request a Service</h3>
    <a href="<?php echo e(route('resident.transactions')); ?>" class="text-sm font-semibold text-teal-600 hover:text-teal-700">My Transactions &rarr;</a>
</div>
<div class="grid grid-cols-2 md:grid-cols-4 gap-6">
    <?php $__currentLoopData = $cards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$icon, $label, $url]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <a href="<?php echo e($url); ?>" class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:border-teal-300 transition flex flex-col items-center justify-center text-center group">
            <div class="w-16 h-16 bg-teal-50 text-teal-600 rounded-2xl flex items-center justify-center mb-4 group-hover:bg-teal-600 group-hover:text-white transition text-2xl"><?php echo e($icon); ?></div>
            <p class="text-sm font-bold text-gray-800"><?php echo e($label); ?></p>
        </a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\resident\services.blade.php ENDPATH**/ ?>