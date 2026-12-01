<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BarangayPulse - <?php echo $__env->yieldContent('title'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>
<body class="bg-surface-bg font-sans text-slate-800 antialiased h-screen flex flex-col overflow-hidden">

    <header class="bg-surface-card border-b border-gray-200 px-8 py-3.5 flex justify-between items-center shrink-0 z-30 shadow-sm">
        <div class="flex items-center gap-3">
            <div class="flex items-end gap-1 text-brand-navy">
                <svg class="w-8 h-8" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M3 10L10 4L17 10V20H12V14H8V20H3V10Z"/>
                    <path d="M12 9.5L16.5 5.5L21 9.5V18H18V13H15V18H12V9.5Z" opacity="0.6"/>
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-bold tracking-tight text-brand-navy leading-none">BarangayPulse</h1>
                <p class="text-[9px] text-gray-500 font-medium tracking-wide mt-1">Platform Administration</p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-brand-teal text-white flex items-center justify-center font-bold shadow-sm ring-2 ring-brand-teal/30">
                <?php echo e(strtoupper(mb_substr(auth()->user()->name, 0, 1))); ?>

            </div>
            <div>
                <p class="text-sm font-bold text-brand-navy leading-none"><?php echo e(auth()->user()->name); ?></p>
                <p class="text-[10px] text-brand-teal font-bold mt-1 uppercase tracking-wider">Super Admin</p>
            </div>
        </div>
    </header>

    <div class="flex flex-1 overflow-hidden">
        <aside class="w-64 bg-brand-navy text-white flex flex-col hidden md:flex shadow-2xl z-20 shrink-0">
            <nav class="flex-1 px-4 space-y-1.5 mt-4 overflow-y-auto text-sm">
                <?php
                    $items = [
                        ['superadmin/dashboard', 'superadmin.dashboard', 'Dashboard', 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                        ['superadmin/barangays*', 'superadmin.barangays.index', 'Barangays', 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
                        ['superadmin/admins*', 'superadmin.admins.index', 'Barangay Admins', 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'],
                        ['superadmin/residents*', 'superadmin.residents.index', 'Residents', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z'],
                        ['superadmin/content*', 'superadmin.content.index', 'Content', 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10l4 4v10a2 2 0 01-2 2zM9 12h6m-6 4h6m-6-8h2'],
                        ['superadmin/activity-logs*', 'superadmin.activity-logs.index', 'Activity Logs', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01'],
                        ['superadmin/profile*', 'superadmin.profile', 'My Profile', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
                    ];
                ?>
                <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$pattern, $routeName, $label, $icon]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route($routeName)); ?>" class="flex items-center px-4 py-2.5 rounded-lg transition <?php echo e(request()->is($pattern) ? 'bg-brand-teal text-white font-bold' : 'text-gray-300 font-medium hover:bg-white hover:bg-opacity-5'); ?>">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?php echo e($icon); ?>"></path></svg>
                        <?php echo e($label); ?>

                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                <div class="pt-4"></div>

                <form method="POST" action="<?php echo e(route('logout')); ?>"><?php echo csrf_field(); ?><button type="submit" class="w-full text-left flex items-center px-4 py-2.5 text-gray-300 font-medium hover:bg-white hover:bg-opacity-5 rounded-lg transition">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    Logout
                </button></form>
            </nav>
            <div class="p-4 border-t border-gray-700 mx-4 my-2 text-center shrink-0">
                <p class="text-[9px] text-gray-400 font-medium leading-relaxed">Stronger Communities, Build Stronger Future</p>
            </div>
        </aside>

        <main class="flex-1 overflow-y-auto p-8 bg-surface-bg">
            <?php if(session('status')): ?>
                <div class="mb-6 p-3 rounded bg-green-50 text-green-700 text-sm" role="status"><?php echo e(session('status')); ?></div>
            <?php endif; ?>
            <?php if(session('warning')): ?>
                <div class="mb-6 p-3 rounded bg-amber-50 text-amber-800 text-sm" role="alert"><?php echo e(session('warning')); ?></div>
            <?php endif; ?>

            <?php echo $__env->yieldContent('content'); ?>
        </main>
    </div>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/layouts/superadmin.blade.php ENDPATH**/ ?>