{{-- The notification email of a form. Plain HTML and escaped output only: no markdown, so what a
     visitor typed can never become a link or markup. --}}
@php $direction = app()->getLocale() === 'fa' ? 'rtl' : 'ltr'; @endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $direction }}">
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: Tahoma, sans-serif; line-height: 1.8;" dir="{{ $direction }}">
    <h1 style="font-size: 18px;">{{ __('New message from the form ":form"', ['form' => $submission->form->name]) }}</h1>

    @foreach ($submission->data as $value)
        <p style="margin: 0 0 12px;">
            <strong>{{ $value['label'] }}</strong><br>
            <span style="white-space: pre-wrap;">{{ $value['value'] }}</span>
        </p>
    @endforeach

    @if ($submission->files)
        <p style="margin: 0 0 12px;">
            <strong>{{ __('Attachments (download them in the admin panel)') }}</strong><br>
            @foreach ($submission->files as $file)
                {{ $file['label'] }}: {{ $file['name'] }}<br>
            @endforeach
        </p>
    @endif

    <p><a href="{{ $adminUrl }}">{{ __('See all messages in the admin panel') }}</a></p>
</body>
</html>
