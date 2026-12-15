@extends('installer.layout', ['step' => 2])

@section('title', __('Requirements'))

@php
    $titles = [
        'php' => __('PHP version'),
        'extensions' => __('PHP extensions'),
        'folders' => __('Folder permissions'),
    ];
@endphp

@section('content')
    @unless ($passed)
        <div class="alert" role="alert">
            {{ __('Some requirements are not met. Fix the items marked in red (in your host's panel: the PHP version/extensions page for extensions, File Manager for permissions), then check again.') }}
        </div>
    @endunless

    @foreach ($checks as $group => $items)
        <section class="card">
            <h2>{{ $titles[$group] ?? $group }}</h2>
            <ul class="checks">
                @foreach ($items as $check)
                    <li>
                        <span>
                            <span class="ltr">{{ $check->label }}</span>
                            @if ($check->detail !== '')
                                <span class="muted"> — {{ $check->detail }}</span>
                            @endif
                        </span>
                        @if ($check->passed)
                            <span class="ok">{{ __('OK') }}</span>
                        @else
                            <span class="bad">{{ __('Missing') }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach

    <div class="actions">
        @if ($passed)
            <a class="button" href="{{ route('installer.database') }}">{{ __('Continue') }}</a>
        @else
            <a class="button" href="{{ route('installer.requirements') }}">{{ __('Check again') }}</a>
        @endif
    </div>
@endsection
