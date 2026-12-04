<?php $__env->startSection('title', 'Resident Dashboard'); ?>
<?php $__env->startSection('header', 'Welcome back, ' . auth()->user()->name . '!'); ?>
<?php $__env->startSection('sub-header', 'Barangay: ' . (auth()->user()->barangay->name ?? '')); ?>

<?php $__env->startSection('content'); ?>
<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    
    <!-- Left Column: Main Content -->
    <div class="xl:col-span-2 space-y-8">
        
        <!-- Quick Services -->
        <section>
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold text-gray-800">Quick Services</h3>
                <a href="<?php echo e(route('resident.services')); ?>" class="text-sm font-semibold text-teal-600 hover:text-teal-700">View All &rarr;</a>
            </div>
            
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <!-- Indigency Card -->
                <a href="<?php echo e(route('resident.service-requests.create', ['type' => 'indigency'])); ?>" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:border-teal-100 transition flex flex-col items-center justify-center text-center group cursor-pointer">
                    <div class="w-14 h-14 bg-teal-50 text-teal-600 rounded-xl flex items-center justify-center mb-3 group-hover:bg-teal-600 group-hover:text-white transition">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    </div>
                    <p class="text-xs font-bold text-gray-700">Certificate of<br>Indigency</p>
                </a>
                
                <!-- Health Card -->
                <a href="<?php echo e(route('resident.health.create')); ?>" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:border-teal-100 transition flex flex-col items-center justify-center text-center group cursor-pointer">
                    <div class="w-14 h-14 bg-teal-50 text-teal-600 rounded-xl flex items-center justify-center mb-3 group-hover:bg-teal-600 group-hover:text-white transition">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                    </div>
                    <p class="text-xs font-bold text-gray-700">Health<br>Appointment</p>
                </a>

                <!-- Blotter Card -->
                <a href="<?php echo e(route('resident.blotter.create')); ?>" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:border-teal-100 transition flex flex-col items-center justify-center text-center group cursor-pointer">
                    <div class="w-14 h-14 bg-teal-50 text-teal-600 rounded-xl flex items-center justify-center mb-3 group-hover:bg-teal-600 group-hover:text-white transition">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"></path></svg>
                    </div>
                    <p class="text-xs font-bold text-gray-700">Blotter<br>Submission</p>
                </a>

                <!-- Report Card -->
                <a href="<?php echo e(route('resident.reports.create')); ?>" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:border-teal-100 transition flex flex-col items-center justify-center text-center group cursor-pointer">
                    <div class="w-14 h-14 bg-teal-50 text-teal-600 rounded-xl flex items-center justify-center mb-3 group-hover:bg-teal-600 group-hover:text-white transition">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path></svg>
                    </div>
                    <p class="text-xs font-bold text-gray-700">Community<br>Report</p>
                </a>
            </div>
        </section>

        <!-- My numbers -->
        <section class="grid grid-cols-3 gap-4">
            <a href="<?php echo e(route('resident.transactions')); ?>" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                <p class="text-3xl font-black text-gray-900"><?php echo e($stats['in_progress']); ?></p>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mt-1">In progress</p>
            </a>
            <a href="<?php echo e(route('resident.transactions')); ?>" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                <p class="text-3xl font-black text-teal-600"><?php echo e($stats['ready']); ?></p>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mt-1">Approved / done</p>
            </a>
            <a href="<?php echo e(route('resident.activities.index')); ?>" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                <p class="text-3xl font-black text-gray-900"><?php echo e($stats['upcoming_events']); ?></p>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mt-1">Events I joined</p>
            </a>
        </section>

        <!-- Recent Transactions -->
        <section class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center bg-white">
                <h3 class="font-bold text-gray-800">Recent Transactions</h3>
                <a href="<?php echo e(route('resident.transactions')); ?>" class="text-sm font-semibold text-teal-600 hover:text-teal-700">View All</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-gray-400 uppercase bg-gray-50 border-b border-gray-100 font-semibold">
                        <tr>
                            <th class="px-4 py-4">Service Type</th>
                            <th class="px-4 py-4">Reference No.</th>
                            <th class="px-4 py-4">Date</th>
                            <th class="px-4 py-4">Status</th>
                            <th class="px-4 py-4"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php $__empty_1 = true; $__currentLoopData = $recent; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-4 py-4 font-bold text-gray-900"><?php echo e(\App\Support\TransactionFeed::label($row)); ?></td>
                                <td class="px-4 py-4 text-gray-500 font-medium"><?php echo e($row->reference_no); ?></td>
                                <td class="px-4 py-4 text-gray-500 font-medium whitespace-nowrap"><?php echo e(\Illuminate\Support\Carbon::parse($row->created_at)->format('F j, Y')); ?></td>
                                <td class="px-4 py-4"><?php echo $__env->make('transactions._badge', ['status' => $row->status], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                                <td class="px-4 py-4 text-right">
                                    <a href="<?php echo e(route(\App\Support\TransactionFeed::routeName($row->kind), \App\Support\TransactionFeed::linkParam($row))); ?>" class="text-teal-600 font-bold hover:underline">Details</a>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">No transactions yet. Start with a service above.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- Right Column: Community Updates Sidebar -->
    <div class="space-y-6">
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
            <div class="flex justify-between items-center mb-6">
                <h3 class="font-bold text-gray-800 text-lg">Community Updates</h3>
                <a href="<?php echo e(route('resident.announcements.index')); ?>" class="text-xs font-bold text-teal-600 bg-teal-50 px-3 py-1 rounded-full hover:bg-teal-100">See All</a>
            </div>

            <div class="space-y-6">
                <?php $__empty_1 = true; $__currentLoopData = $announcements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $announcement): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="relative pl-4">
                        <div class="absolute left-0 top-0 bottom-0 w-1 <?php echo e($announcement->is_urgent ? 'bg-red-500' : 'bg-teal-500'); ?> rounded-full"></div>
                        <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-1 flex justify-between">
                            <span><?php echo e($announcement->is_urgent ? 'Urgent · ' : ''); ?><?php echo e($announcement->category); ?></span>
                            <span><?php echo e($announcement->published_at?->format('M j, Y')); ?></span>
                        </p>
                        <h4 class="text-sm font-bold text-gray-900 mb-1"><?php echo e($announcement->title); ?></h4>
                        <p class="text-xs text-gray-500 leading-relaxed mb-2"><?php echo e($announcement->excerpt(110)); ?></p>
                        <a href="<?php echo e(route('resident.announcements.show', $announcement->id)); ?>" class="text-xs font-bold text-teal-600 hover:underline">Read more &rarr;</a>
                    </div>
                    <?php if(! $loop->last): ?><hr class="border-gray-100"><?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="text-sm text-gray-400">No announcements from your barangay yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
            <div class="flex justify-between items-center mb-6">
                <h3 class="font-bold text-gray-800 text-lg">Upcoming Events</h3>
                <a href="<?php echo e(route('resident.activities.index')); ?>" class="text-xs font-bold text-teal-600 bg-teal-50 px-3 py-1 rounded-full hover:bg-teal-100">See All</a>
            </div>
            <div class="space-y-4">
                <?php $__empty_1 = true; $__currentLoopData = $events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <a href="<?php echo e(route('resident.activities.show', $event->id)); ?>" class="flex gap-3 group">
                        <div class="w-12 shrink-0 text-center bg-teal-50 text-teal-700 rounded-xl py-1.5">
                            <p class="text-[10px] font-bold uppercase"><?php echo e($event->starts_at->format('M')); ?></p>
                            <p class="text-lg font-black leading-none"><?php echo e($event->starts_at->format('j')); ?></p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-gray-900 group-hover:text-teal-600 truncate"><?php echo e($event->title); ?></p>
                            <p class="text-xs text-gray-500"><?php echo e($event->starts_at->format('g:i A')); ?> · <?php echo e($event->venue); ?></p>
                        </div>
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="text-sm text-gray-400">No upcoming events right now.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\resident\dashboard.blade.php ENDPATH**/ ?>