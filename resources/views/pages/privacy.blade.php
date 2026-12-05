{{-- /privacy — the privacy policy. Its text is edited in Dashboard → Settings → Privacy policy. --}}
@extends('layouts.site')

@section('title', 'Privacy policy — '.setting('site_name'))
@section('description', 'What '.setting('site_name').' collects through this website, why, and what you can ask us to do with it.')

@section('content')
  <article class="page section" aria-labelledby="privacy-title">
    <div class="container container--narrow">
      <nav class="page__crumbs mono" aria-label="Breadcrumb">
        <a class="link-underline" href="{{ route('home') }}">Home</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">Privacy policy</span>
      </nav>

      <header class="section-head page__head">
        <span class="section-label"><span class="idx">—</span> LEGAL</span>
        <h1 class="section-title page__title" id="privacy-title" data-reveal="lines">Privacy policy</h1>
      </header>

      <div class="prose" data-reveal="up">
        {!! safe_markdown(setting('privacy_policy')) !!}

        @if (setting('contact_email'))
          <p>Questions about your information? Email <a href="mailto:{{ setting('contact_email') }}">{{ setting('contact_email') }}</a>.</p>
        @endif
      </div>
    </div>
  </article>
@endsection
