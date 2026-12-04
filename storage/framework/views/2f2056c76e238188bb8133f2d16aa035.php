<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title><?php echo $__env->yieldContent('code'); ?> - <?php echo $__env->yieldContent('title'); ?> | BarangayPulse</title>
    
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:#f4f7fa;color:#1e293b;font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif}
        .card{max-width:460px;width:100%;background:#fff;border-radius:16px;box-shadow:0 10px 30px rgba(15,36,64,.1);overflow:hidden;text-align:center}
        .top{background:#0f2440;color:#fff;padding:22px 24px;font-weight:700;letter-spacing:-.01em;font-size:18px}
        .body{padding:32px 28px 28px}
        .code{font-size:56px;font-weight:800;color:#0d9488;line-height:1;margin:0 0 8px}
        h1{font-size:20px;color:#0f2440;margin:0 0 10px}
        p{font-size:14px;line-height:1.6;color:#64748b;margin:0 0 22px}
        .actions{display:flex;gap:10px;justify-content:center;flex-wrap:wrap}
        a.btn{display:inline-block;padding:10px 18px;border-radius:12px;font-size:13px;font-weight:700;text-decoration:none;background:#0d9488;color:#fff}
        a.btn.alt{background:#fff;color:#0f2440;border:1px solid #e2e8f0}
        a.btn:focus-visible{outline:2px solid #0f2440;outline-offset:2px}
    </style>
</head>
<body>
<main class="card">
    <div class="top">BarangayPulse</div>
    <div class="body">
        <p class="code"><?php echo $__env->yieldContent('code'); ?></p>
        <h1><?php echo $__env->yieldContent('title'); ?></h1>
        <p><?php echo $__env->yieldContent('message'); ?></p>
        <div class="actions">
            <?php
                $user = auth()->user();
                $home = $user ? $user->dashboardPath() : '/';
            ?>
            <a class="btn" href="<?php echo e($home); ?>"><?php echo e($user ? 'Back to my dashboard' : 'Go to home page'); ?></a>
            <a class="btn alt" href="javascript:history.back()">Go back</a>
        </div>
    </div>
</main>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\errors\layout.blade.php ENDPATH**/ ?>