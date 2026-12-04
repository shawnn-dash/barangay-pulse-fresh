<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $__env->yieldContent('title'); ?> - BarangayPulse</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>
<body class="bg-surface-bg font-sans text-slate-800 antialiased min-h-screen p-4 sm:p-8">
    <main class="max-w-3xl mx-auto bg-surface-card rounded-2xl shadow-xl overflow-hidden">
        <header class="bg-brand-navy text-white px-8 py-6 flex items-center justify-between gap-4">
            <a href="/" class="text-xl font-bold tracking-tight">BarangayPulse</a>
            <nav class="flex gap-4 text-xs font-bold">
                <a href="<?php echo e(route('legal.terms')); ?>" class="<?php echo e(request()->routeIs('legal.terms') ? 'underline' : 'opacity-80 hover:opacity-100'); ?>">Terms of Service</a>
                <a href="<?php echo e(route('legal.privacy')); ?>" class="<?php echo e(request()->routeIs('legal.privacy') ? 'underline' : 'opacity-80 hover:opacity-100'); ?>">Privacy Policy</a>
            </nav>
        </header>
        <article class="px-8 py-8 space-y-5 text-sm leading-relaxed text-gray-600 [&_h2]:text-brand-navy [&_h2]:font-bold [&_h2]:text-base [&_h2]:mt-6 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-1">
            <h1 class="text-2xl font-bold text-brand-navy"><?php echo $__env->yieldContent('title'); ?></h1>
            <p class="text-xs text-gray-400">Last updated: <?php echo e(config('legal.updated', 'December 2026')); ?></p>
            <?php echo $__env->yieldContent('content'); ?>
            <p class="pt-4 border-t border-gray-100 text-xs text-gray-400">Questions about this page? Contact your barangay office through the BarangayPulse portal.</p>
        </article>
    </main>
    <p class="text-center mt-6 text-xs"><a href="/" class="text-brand-teal font-bold">&larr; Back to BarangayPulse</a></p>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\legal\layout.blade.php ENDPATH**/ ?>