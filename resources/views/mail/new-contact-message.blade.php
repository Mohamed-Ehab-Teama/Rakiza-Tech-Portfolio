{{-- Plain-text email: {!! !!} prints the text as-is (no HTML escaping needed in text mail). --}}
New message from the {!! setting('site_name') !!} website

From:     {!! $contactMessage->name !!} <{!! $contactMessage->email !!}>
@foreach ($contactMessage->details() as $label => $value)
{!! str_pad($label.':', 9) !!} {!! $value !!}
@endforeach
Sent:     {{ $contactMessage->created_at->format('Y-m-d H:i') }}

{!! $contactMessage->message !!}

—
Reply to this email to answer {!! $contactMessage->name !!} directly.
@if ($contactMessage->whatsappUrl())
WhatsApp: {{ $contactMessage->whatsappUrl() }}
@endif
All messages: {{ route('admin.messages.index') }}
