<?php $__env->startSection('title', 'Admin Dashboard'); ?>

<?php $__env->startSection('content'); ?>
<?php
    $barangayName = auth()->user()->barangay?->name;
    $tiles = [
        ['Pending Service Requests', $counts['pending_services'], route('admin.services.index', ['status' => 'pending']), $counts['pending_services'] > 0],
        ['Residents Awaiting Verification', $counts['pending_verifications'], route('admin.residents.index'), $counts['pending_verifications'] > 0],
        ['Open Community Reports', $counts['open_reports'], route('admin.reports.index'), $counts['open_reports'] > 0],
        ['Pending Blotter Reports', $counts['pending_blotter'], route('admin.blotter.index', ['status' => 'pending']), $counts['pending_blotter'] > 0],
        ['Pending Health Appointments', $counts['pending_appointments'], route('admin.appointments.index', ['status' => 'pending']), $counts['pending_appointments'] > 0],
        ['Upcoming Events', $counts['upcoming_activities'], route('admin.activities.index'), false],
    ];
    $breakdownColors = ['Waiting' => 'bg-yellow-400', 'In process' => 'bg-blue-500', 'Done' => 'bg-brand-teal', 'Closed' => 'bg-gray-400'];
?>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">

    <!-- Left Column -->
    <div class="xl:col-span-2 space-y-8">

        <!-- Welcome Banner -->
        <div class="bg-brand-navy text-white rounded-2xl p-8 relative overflow-hidden shadow-lg flex justify-between items-center">
            <div class="absolute -right-12 -bottom-12 w-48 h-48 bg-brand-teal rounded-full filter blur-3xl opacity-20"></div>
            <div class="relative z-10 max-w-lg">
                <span class="bg-brand-teal/30 text-teal-300 text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-wider mb-3 inline-block">
                    Admin Dashboard: <?php echo e($barangayName); ?>

                </span>
                <h2 class="text-3xl font-extrabold mb-2">Welcome Back, <?php echo e(\Illuminate\Support\Str::of(auth()->user()->name)->before(' ')); ?>!</h2>
                <p class="text-sm text-gray-300 leading-relaxed">
                    <?php if($counts['open_total'] > 0): ?>
                        <?php echo e($counts['open_total']); ?> <?php echo e(\Illuminate\Support\Str::plural('item', $counts['open_total'])); ?> in your barangay <?php echo e($counts['open_total'] === 1 ? 'is' : 'are'); ?> waiting for action.
                    <?php else: ?>
                        You're all caught up. Nothing is waiting for action right now.
                    <?php endif; ?>
                </p>
            </div>
            <div class="relative z-10 hidden md:block text-right">
                <p class="text-sm font-bold text-brand-teal"><?php echo e(number_format($counts['residents'])); ?> <?php echo e(\Illuminate\Support\Str::plural('resident', $counts['residents'])); ?></p>
                <p class="text-xs text-gray-400">in <?php echo e($barangayName); ?></p>
            </div>
        </div>

        <!-- Headline tiles -->
        <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
            <?php $__currentLoopData = $tiles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $url, $highlight]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e($url); ?>" class="bg-surface-card p-5 rounded-2xl border <?php echo e($highlight ? 'border-brand-teal/40' : 'border-gray-100'); ?> shadow-sm hover:shadow-md transition block">
                    <p class="text-3xl font-black <?php echo e($highlight ? 'text-brand-teal' : 'text-brand-navy'); ?>"><?php echo e(number_format($value)); ?></p>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mt-1"><?php echo e($label); ?></p>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        <!-- Action queue -->
        <div class="bg-surface-card rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center bg-white">
                <h3 class="font-bold text-brand-navy text-lg">Waiting for Action</h3>
                <a href="<?php echo e(route('admin.services.index')); ?>" class="text-xs font-bold text-brand-teal hover:underline">Service requests &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-gray-400 uppercase bg-gray-50 border-b border-gray-100 font-semibold">
                        <tr>
                            <th class="px-4 py-4">Resident</th>
                            <th class="px-4 py-4">Type</th>
                            <th class="px-4 py-4">Submitted</th>
                            <th class="px-4 py-4">Status</th>
                            <th class="px-4 py-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php $__empty_1 = true; $__currentLoopData = $queue; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-4 py-4 font-bold text-brand-navy whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-gray-200 font-bold flex items-center justify-center text-xs shrink-0"><?php echo e(strtoupper(mb_substr($item->applicant, 0, 1))); ?></div>
                                        <?php echo e($item->applicant); ?>

                                    </div>
                                </td>
                                <td class="px-4 py-4 text-gray-700 font-medium"><?php echo e($item->label); ?></td>
                                <td class="px-4 py-4 text-gray-500 font-medium whitespace-nowrap" title="<?php echo e($item->created_at->format('M j, Y g:i A')); ?>"><?php echo e($item->created_at->diffForHumans()); ?></td>
                                <td class="px-4 py-4 whitespace-nowrap"><?php echo $__env->make('transactions._badge', ['status' => $item->status], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                                <td class="px-4 py-4 text-right whitespace-nowrap">
                                    <a href="<?php echo e($item->url); ?>" class="bg-brand-teal hover:bg-brand-tealHover text-white px-4 py-1.5 rounded-lg text-xs font-bold shadow-sm transition inline-block">Manage</a>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="5" class="px-4 py-10 text-center text-gray-400">Nothing is waiting. New requests, reports and appointments will show up here.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Trend -->
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
            <div class="flex justify-between items-start mb-5">
                <div>
                    <h3 class="font-bold text-brand-navy text-lg">Transactions per Month</h3>
                    <p class="text-xs text-gray-400">Service requests, blotter, health appointments and community reports, last 6 months.</p>
                </div>
                <div class="text-right">
                    <p class="text-2xl font-black text-brand-navy"><?php echo e($avgResponseHours === null ? '–' : ($avgResponseHours < 48 ? $avgResponseHours.' h' : round($avgResponseHours / 24, 1).' d')); ?></p>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Avg. response (30 days)</p>
                </div>
            </div>
            <?php echo $__env->make('partials.trend-chart', ['trend' => $trend, 'title' => 'Transactions per month'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>

        <!-- By type -->
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
            <h3 class="font-bold text-brand-navy text-lg mb-4">All-time Transactions by Type</h3>
            <?php echo $__env->make('partials.bar-list', ['items' => collect($byType)->mapWithKeys(fn ($t) => [$t['label'] => $t['total']])->all()], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </div>

    <!-- Right Column -->
    <div class="space-y-6">

        <!-- Status breakdown -->
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
            <h3 class="font-bold text-brand-navy text-base mb-4">Where Everything Stands</h3>
            <?php echo $__env->make('partials.bar-list', ['items' => $breakdown, 'colors' => $breakdownColors], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>

        <!-- Needs attention -->
        <div class="<?php echo e($attention->isEmpty() ? 'bg-surface-card border-gray-100' : 'bg-red-50 border-red-200'); ?> border p-6 rounded-2xl shadow-sm">
            <h3 class="font-bold <?php echo e($attention->isEmpty() ? 'text-brand-navy' : 'text-red-800'); ?> text-sm uppercase tracking-wider flex items-center gap-1.5 mb-3">
                <?php if($attention->isNotEmpty()): ?><span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span><?php endif; ?>
                Needs Attention
            </h3>
            <?php $__empty_1 = true; $__currentLoopData = $attention; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <a href="<?php echo e($item->url); ?>" class="block bg-white/70 p-3 rounded-xl border border-red-100 mb-2 hover:bg-white transition">
                    <p class="text-xs font-bold text-red-800"><?php echo e($item->label); ?> &middot; <?php echo e($item->applicant); ?></p>
                    <p class="text-[11px] text-red-700 mt-0.5 truncate"><?php echo e($item->summary); ?></p>
                    <p class="text-[10px] text-red-500 mt-1">Waiting <?php echo e($item->created_at->diffForHumans(null, true)); ?></p>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="text-xs text-gray-400">No request has been waiting more than <?php echo e($attentionDays); ?> days.</p>
            <?php endif; ?>
        </div>

        <!-- Quick Actions -->
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
            <h3 class="font-bold text-brand-navy text-base mb-4">Quick Actions</h3>
            <div class="grid grid-cols-2 gap-3">
                <a href="<?php echo e(route('admin.announcements.create')); ?>" class="bg-gray-100 hover:bg-gray-200 text-brand-navy font-bold text-xs py-3 px-3 rounded-xl transition text-center">New Announcement</a>
                <a href="<?php echo e(route('admin.activities.create')); ?>" class="bg-gray-100 hover:bg-gray-200 text-brand-navy font-bold text-xs py-3 px-3 rounded-xl transition text-center">New Event</a>
                <a href="<?php echo e(route('admin.residents.create')); ?>" class="bg-gray-100 hover:bg-gray-200 text-brand-navy font-bold text-xs py-3 px-3 rounded-xl transition text-center">Add Resident</a>
                <a href="<?php echo e(route('admin.infrastructure.create')); ?>" class="bg-gray-100 hover:bg-gray-200 text-brand-navy font-bold text-xs py-3 px-3 rounded-xl transition text-center">New Project</a>
            </div>
        </div>

        <!-- Community -->
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
            <h3 class="font-bold text-brand-navy text-base mb-4">Community Content</h3>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500"><a href="<?php echo e(route('admin.coordination.index')); ?>" class="hover:underline">Inter-barangay replies due</a></dt><dd class="font-bold <?php echo e($counts['coordination_waiting'] > 0 ? 'text-red-600' : 'text-brand-navy'); ?>"><?php echo e($counts['coordination_waiting']); ?></dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Published announcements</dt><dd class="font-bold text-brand-navy"><?php echo e($counts['announcements']); ?></dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Ongoing projects</dt><dd class="font-bold text-brand-navy"><?php echo e($counts['active_projects']); ?></dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Open Freedom Wall concerns</dt><dd class="font-bold text-brand-navy"><?php echo e($counts['open_feedback']); ?></dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Posts reported by residents</dt><dd class="font-bold <?php echo e($counts['flagged_posts'] > 0 ? 'text-red-600' : 'text-brand-navy'); ?>"><?php echo e($counts['flagged_posts']); ?></dd></div>
            </dl>
        </div>

        <!-- Recent Admin Activity -->
        <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
            <h3 class="font-bold text-brand-navy text-base mb-4">Recent Admin Activity</h3>
            <div class="space-y-3">
                <?php $__empty_1 = true; $__currentLoopData = $activity; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-100">
                        <p class="text-xs font-bold text-brand-navy"><?php echo e($log->description); ?></p>
                        <p class="text-[10px] text-gray-400 mt-0.5"><?php echo e($log->created_at->diffForHumans()); ?> &bull; By <?php echo e($log->user?->name ?? 'System'); ?></p>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="text-xs text-gray-400">No admin actions recorded yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/admin/dashboard.blade.php ENDPATH**/ ?>