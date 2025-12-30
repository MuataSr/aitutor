@component('mail::message')
# {{ $title }}

{{ $message }}

@if($link)
@component('mail::button', ['url' => $link, 'color' => $priority === 'high' ? 'red' : 'primary'])
View Details
@endcomponent
@endif

---
<p class="text-xs text-gray-500">
    You received this notification from AITutor.
    @if($priority === 'low')
    This is a low-priority notification - we sent it to your inbox for your convenience.
    @elseif($priority === 'medium')
    This is an informational update from AITutor.
    @else
    This is an important notification that may require your attention.
    @endif
</p>
@endcomponent
