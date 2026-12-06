@extends('installer.layout')

@section('title', __('Storage is not writable'))

@section('content')
    <section class="card">
        <h2 class="bad">{{ __('Storage is not writable') }}</h2>
        <p>{{ __('The installer cannot write to the storage folder, so it cannot keep its setup token. In your host\'s file manager, give the storage and bootstrap/cache folders write permission (755, or 775 on some hosts), then reload this page.') }}</p>
    </section>
@endsection
