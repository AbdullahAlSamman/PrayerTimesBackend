@extends('layouts.app')

@section('content')
<section class="hero">
    <div class="container hero__inner">
        <div class="hero__text">
            <h1>{{ config('site.name') }}</h1>
            <p class="lead">{{ config('site.tagline') }}</p>
            <p>{{ config('site.description') }}</p>
            @if (config('site.play_store_url'))
                <a class="btn" href="{{ config('site.play_store_url') }}" rel="noopener">Get it on Google Play</a>
            @else
                <span class="btn btn--disabled" aria-disabled="true">Coming soon to Google Play</span>
            @endif
        </div>

        <div class="phone" aria-hidden="true">
            <div class="phone__screen">
                <div class="phone__next">Next prayer</div>
                <div class="phone__name">Asr</div>
                <div class="phone__time">02:58 PM</div>
                <ul class="phone__list">
                    <li><span>Fajr</span><span>04:51</span></li>
                    <li><span>Sunrise</span><span>06:12</span></li>
                    <li><span>Dhuhr</span><span>11:47</span></li>
                    <li class="is-active"><span>Asr</span><span>14:58</span></li>
                    <li><span>Maghrib</span><span>17:21</span></li>
                    <li><span>Isha</span><span>18:41</span></li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section id="features" class="section">
    <div class="container">
        <h2>Features</h2>
        <div class="grid">
            @foreach (config('site.features') as $feature)
                <article class="card">
                    <div class="card__icon" aria-hidden="true">{{ $feature['icon'] }}</div>
                    <h3>{{ $feature['title'] }}</h3>
                    <p>{{ $feature['text'] }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

@if (config('site.screenshots'))
<section class="section section--alt">
    <div class="container">
        <h2>Screenshots</h2>
        <div class="shots">
            @foreach (config('site.screenshots') as $shot)
                <img src="{{ asset($shot) }}" alt="{{ config('site.name') }} screenshot" loading="lazy">
            @endforeach
        </div>
    </div>
</section>
@endif

<section id="api" class="section section--alt">
    <div class="container">
        <h2>Public API</h2>
        <p>The app is powered by a small read-only JSON API. Dates are matched exactly as stored.</p>
        <table class="endpoints">
            <thead><tr><th>Endpoint</th><th>Returns</th></tr></thead>
            <tbody>
                <tr><td><code>GET /api/prayers</code></td><td>Every day, as flat rows.</td></tr>
                <tr><td><code>GET /api/prayer/{date}</code></td><td>The flat row for one date.</td></tr>
                <tr><td><code>GET /api/prayer/nested/{date}</code></td><td>One date with times grouped under <code>prayers</code>.</td></tr>
            </tbody>
        </table>
        <p class="note">When there is no data, the API answers HTTP 200 with <code>{"response":"No data available","success":false}</code>.</p>
    </div>
</section>
@endsection
