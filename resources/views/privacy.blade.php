@extends('layouts.app')

@section('title', 'Privacy policy - '.config('site.name'))

@section('content')
<section class="section">
    <div class="container prose">
        <h1>Privacy policy</h1>
        {{-- TODO: replace with the real policy once the app's data practices are confirmed. --}}
        <p><strong>Draft placeholder.</strong> This text must be replaced with the real privacy policy before the app is published on Google Play.</p>
        <p>{{ config('site.name') }} reads publicly available prayer times from this server. The API requests contain only the date being looked up.</p>
        @if (config('site.contact_email'))
            <p>Questions: <a href="mailto:{{ config('site.contact_email') }}">{{ config('site.contact_email') }}</a></p>
        @endif
    </div>
</section>
@endsection
