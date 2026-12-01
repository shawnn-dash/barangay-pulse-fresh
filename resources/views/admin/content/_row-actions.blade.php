{{-- Needs $record and $name. Every button posts to a server-checked route; nothing is deleted. --}}
<div class="flex items-center justify-end gap-3 text-xs font-bold whitespace-nowrap">
    @unless($record->isArchived())
        <a href="{{ route("admin.{$name}.edit", $record->id) }}" class="text-brand-teal hover:underline">Edit</a>
    @endunless
    @if($record->isDraft())
        <form method="POST" action="{{ route("admin.{$name}.publish", $record->id) }}">@csrf @method('PATCH')<button type="submit" class="text-green-700 hover:underline">Publish</button></form>
    @endif
    @if($record->isPublished())
        <form method="POST" action="{{ route("admin.{$name}.unpublish", $record->id) }}" onsubmit="return confirm('Move this back to drafts? Residents will no longer see it.')">@csrf @method('PATCH')<button type="submit" class="text-amber-700 hover:underline">Unpublish</button></form>
    @endif
    @if($record->isArchived())
        <form method="POST" action="{{ route("admin.{$name}.restore", $record->id) }}">@csrf @method('PATCH')<button type="submit" class="text-green-700 hover:underline">Restore</button></form>
    @else
        <form method="POST" action="{{ route("admin.{$name}.archive", $record->id) }}" onsubmit="return confirm('Archive this? It is kept but hidden from residents.')">@csrf @method('PATCH')<button type="submit" class="text-red-600 hover:underline">Archive</button></form>
    @endif
</div>
