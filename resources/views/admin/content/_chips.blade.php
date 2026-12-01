{{-- Publication status chips. Needs $name, $counts, $status, $term; optional $keep (other filters to preserve). --}}
@php $keep = $keep ?? []; @endphp
<div class="flex flex-wrap gap-2 mb-4">
    <a href="{{ route("admin.{$name}.index", array_filter($keep + ['q' => $term])) }}" class="px-4 py-1.5 rounded-full text-xs font-bold {{ $status === '' ? 'bg-brand-teal text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">All ({{ $counts->sum() }})</a>
    @foreach(['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'] as $key => $label)
        <a href="{{ route("admin.{$name}.index", array_filter($keep + ['status' => $key, 'q' => $term])) }}" class="px-4 py-1.5 rounded-full text-xs font-bold {{ $status === $key ? 'bg-brand-teal text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
    @endforeach
</div>
