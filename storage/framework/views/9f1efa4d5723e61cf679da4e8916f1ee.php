<div>
    <label for="hearing_at" class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Hearing / mediation date and time</label>
    <input type="datetime-local" name="hearing_at" id="hearing_at" value="<?php echo e(old('hearing_at', $record->hearing_at?->format('Y-m-d\TH:i'))); ?>" class="w-full bg-gray-50 border border-gray-200 text-xs text-gray-700 rounded-xl p-3 outline-none">
    <p class="text-[10px] text-gray-400 mt-1">Required when scheduling a hearing.</p>
    <?php $__errorArgs = ['hearing_at'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
</div>
<div>
    <label for="internal_notes" class="block text-[10px] font-bold text-amber-600 uppercase tracking-wider mb-1">Private notes (never shown to the resident)</label>
    <textarea name="internal_notes" id="internal_notes" rows="3" maxlength="2000" class="w-full bg-amber-50 border border-amber-200 text-xs text-gray-700 rounded-xl p-3 outline-none"><?php echo e(old('internal_notes', $record->internal_notes)); ?></textarea>
    <?php $__errorArgs = ['internal_notes'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-700 mt-1"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
</div>
<?php /**PATH C:\xampp\htdocs\barangay-pulse\resources\views\admin\transactions\extras\blotter.blade.php ENDPATH**/ ?>