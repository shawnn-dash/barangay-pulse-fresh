<?php $__env->startSection('title', $barangay->name); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-6">
    <a href="<?php echo e(route('admin.network.index')); ?>" class="text-xs font-bold text-brand-teal hover:underline">&larr; Barangay Network</a>

    <!-- Banner -->
    <div class="bg-brand-navy p-8 rounded-2xl text-white shadow-sm relative overflow-hidden flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="absolute -right-12 -bottom-12 w-48 h-48 bg-brand-teal rounded-full filter blur-3xl opacity-20"></div>
        <div class="relative z-10">
            <span class="bg-brand-teal text-white text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-wider"><?php echo e($isOwn ? 'Your barangay: this is how others see you' : 'Public profile'); ?></span>
            <h2 class="text-2xl font-extrabold mt-3"><?php echo e($barangay->name); ?></h2>
            <p class="text-xs text-gray-300 mt-1"><?php echo e($barangay->municipality); ?>, <?php echo e($barangay->province); ?></p>
        </div>
        <?php if (! ($isOwn)): ?>
            <a href="<?php echo e(route('admin.coordination.create', ['to' => $barangay->id])); ?>" class="relative z-10 bg-brand-teal hover:bg-brand-tealHover text-white font-bold px-5 py-2.5 rounded-xl text-sm transition shrink-0">Send a request</a>
        <?php endif; ?>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">

            <div class="grid grid-cols-3 gap-4">
                <?php $__currentLoopData = [['Residents', $stats['residents']], ['Ongoing projects', $stats['ongoing_projects']], ['Upcoming events', $stats['upcoming_events']]]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="bg-surface-card p-5 rounded-2xl border border-gray-100 shadow-sm">
                        <p class="text-3xl font-black text-brand-navy"><?php echo e(number_format($value)); ?></p>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mt-1"><?php echo e($label); ?></p>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>

            <!-- Announcements -->
            <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
                <h3 class="font-bold text-brand-navy mb-4">Latest Announcements</h3>
                <div class="space-y-3">
                    <?php $__empty_1 = true; $__currentLoopData = $announcements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <div class="p-4 bg-gray-50 rounded-xl border <?php echo e($a->is_urgent ? 'border-red-200' : 'border-gray-100'); ?>">
                            <p class="text-[10px] font-bold uppercase tracking-wider <?php echo e($a->is_urgent ? 'text-red-600' : 'text-gray-400'); ?>"><?php echo e($a->is_urgent ? 'Urgent · ' : ''); ?><?php echo e($a->category); ?> · <?php echo e($a->published_at?->format('M j, Y')); ?></p>
                            <h4 class="font-bold text-brand-navy text-sm mt-1"><?php echo e($a->title); ?></h4>
                            <p class="text-xs text-gray-500 mt-1 leading-relaxed"><?php echo e($a->excerpt(180)); ?></p>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <p class="text-sm text-gray-400">No public announcements yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Projects -->
            <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
                <h3 class="font-bold text-brand-navy mb-4">Infrastructure Projects</h3>
                <div class="space-y-4">
                    <?php $__empty_1 = true; $__currentLoopData = $projects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <div>
                            <div class="flex justify-between text-sm">
                                <span class="font-bold text-brand-navy"><?php echo e($p->title); ?></span>
                                <span class="text-xs font-bold text-gray-400 uppercase"><?php echo e(ucfirst($p->phase)); ?> · <?php echo e($p->progress); ?>%</span>
                            </div>
                            <div class="h-2 bg-gray-100 rounded-full mt-2 overflow-hidden"><div class="h-full bg-brand-teal rounded-full" style="width: <?php echo e((int) $p->progress); ?>%"></div></div>
                            <p class="text-[11px] text-gray-400 mt-1"><?php echo e($p->location); ?></p>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <p class="text-sm text-gray-400">No public projects yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <!-- Contact -->
            <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
                <h3 class="font-bold text-brand-navy mb-4">Contact</h3>
                <dl class="space-y-3 text-sm">
                    <div><dt class="text-[10px] font-bold text-gray-400 uppercase">Address</dt><dd class="text-gray-700"><?php echo e($barangay->address ?: 'Not provided'); ?></dd></div>
                    <div><dt class="text-[10px] font-bold text-gray-400 uppercase">Phone</dt><dd class="text-gray-700"><?php echo e($barangay->contact_number ?: 'Not provided'); ?></dd></div>
                    <div><dt class="text-[10px] font-bold text-gray-400 uppercase">Email</dt><dd class="text-gray-700 break-all"><?php echo e($barangay->contact_email ?: 'Not provided'); ?></dd></div>
                    <div><dt class="text-[10px] font-bold text-gray-400 uppercase">Barangay admins</dt><dd class="text-gray-700"><?php echo e($contacts->isEmpty() ? 'None assigned' : $contacts->implode(', ')); ?></dd></div>
                </dl>
            </div>

            <!-- Events -->
            <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
                <h3 class="font-bold text-brand-navy mb-4">Upcoming Events</h3>
                <div class="space-y-3">
                    <?php $__empty_1 = true; $__currentLoopData = $events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <div class="flex gap-3">
                            <div class="w-12 shrink-0 text-center bg-teal-50 text-teal-700 rounded-xl py-1.5">
                                <p class="text-[10px] font-bold uppercase"><?php echo e($e->starts_at->format('M')); ?></p>
                                <p class="text-lg font-black leading-none"><?php echo e($e->starts_at->format('j')); ?></p>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-brand-navy truncate"><?php echo e($e->title); ?></p>
                                <p class="text-xs text-gray-500"><?php echo e($e->starts_at->format('g:i A')); ?> · <?php echo e($e->venue); ?></p>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <p class="text-sm text-gray-400">No upcoming public events.</p>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (! ($isOwn)): ?>
                <!-- Conversations with them -->
                <div class="bg-surface-card p-6 rounded-2xl border border-gray-100 shadow-sm">
                    <h3 class="font-bold text-brand-navy mb-4">Your Conversations</h3>
                    <div class="space-y-3">
                        <?php $__empty_1 = true; $__currentLoopData = $conversations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <a href="<?php echo e(route('admin.coordination.show', $c->id)); ?>" class="block p-3 bg-gray-50 rounded-xl border border-gray-100 hover:bg-gray-100 transition">
                                <p class="text-xs font-bold text-brand-navy truncate"><?php echo e($c->subject); ?></p>
                                <p class="text-[10px] text-gray-400 mt-0.5 flex items-center gap-2"><?php echo $__env->make('admin.coordination._status', ['status' => $c->status], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?> <?php echo e($c->last_message_at?->diffForHumans()); ?></p>
                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <p class="text-sm text-gray-400">No requests between your barangays yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views/admin/network-show.blade.php ENDPATH**/ ?>