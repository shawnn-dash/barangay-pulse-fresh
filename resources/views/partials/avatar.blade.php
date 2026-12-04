{{-- Profile picture or, without one, the first letter of the name. Needs: $user, $class (size/ring/text classes). --}}
@if($user->avatar_path)
    <img src="{{ $user->avatarUrl() }}" alt="" class="rounded-full object-cover {{ $class }}" loading="lazy">
@else
    <div class="rounded-full bg-brand-teal text-white flex items-center justify-center {{ $class }}" aria-hidden="true">{{ $user->initial() }}</div>
@endif
