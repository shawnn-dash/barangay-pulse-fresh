
<div class="flex items-center justify-end gap-3 text-xs font-bold whitespace-nowrap">
    <?php if (! ($record->isArchived())): ?>
        <a href="<?php echo e(route("admin.{$name}.edit", $record->id)); ?>" class="text-brand-teal hover:underline">Edit</a>
    <?php endif; ?>
    <?php if($record->isDraft()): ?>
        <form method="POST" action="<?php echo e(route("admin.{$name}.publish", $record->id)); ?>"><?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?><button type="submit" class="text-green-700 hover:underline">Publish</button></form>
    <?php endif; ?>
    <?php if($record->isPublished()): ?>
        <form method="POST" action="<?php echo e(route("admin.{$name}.unpublish", $record->id)); ?>" onsubmit="return confirm('Move this back to drafts? Residents will no longer see it.')"><?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?><button type="submit" class="text-amber-700 hover:underline">Unpublish</button></form>
    <?php endif; ?>
    <?php if($record->isArchived()): ?>
        <form method="POST" action="<?php echo e(route("admin.{$name}.restore", $record->id)); ?>"><?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?><button type="submit" class="text-green-700 hover:underline">Restore</button></form>
    <?php else: ?>
        <form method="POST" action="<?php echo e(route("admin.{$name}.archive", $record->id)); ?>" onsubmit="return confirm('Archive this? It is kept but hidden from residents.')"><?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?><button type="submit" class="text-red-600 hover:underline">Archive</button></form>
    <?php endif; ?>
</div>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\content\_row-actions.blade.php ENDPATH**/ ?>