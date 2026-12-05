{{-- /projects/{slug} — one project's case study (ProjectController@show). --}}
@extends('layouts.site')

@php
    $metaDescription = $project->seo_description
        ?: Str::limit($project->summary ?: strip_tags(safe_markdown($project->description)), 160);
@endphp

@section('title', ($project->seo_title ?: $project->title).' — '.setting('site_name'))
@section('description', $metaDescription)
@section('og_type', 'article')
@if ($project->cover_url)
  @section('og_image', $project->cover_url)
@endif

@if ($isPreview)
  {{-- Draft previews are only for the team: keep them out of search engines. --}}
  @push('head')
    <meta name="robots" content="noindex, nofollow" />
  @endpush
@endif

@push('jsonld')
  @php
      $creativeWork = array_filter([
          '@context' => 'https://schema.org',
          '@type' => 'CreativeWork',
          'name' => $project->title,
          'headline' => $project->role,
          'description' => $metaDescription,
          'url' => localized_route('projects.show', $project),
          'image' => array_values(array_filter([$project->cover_url, ...$project->images->pluck('url')->all()])) ?: null,
          'dateCreated' => $project->year ? (string) $project->year : null,
          'keywords' => $project->tags ? implode(', ', $project->tags) : null,
          'creator' => ['@type' => 'Organization', 'name' => setting('site_name'), 'url' => localized_route('home')],
      ]);
  @endphp
  <script type="application/ld+json">@json($creativeWork, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)</script>
@endpush

@section('content')
  <article class="page section project" aria-labelledby="project-title">
    @if ($isPreview)
      <div class="page__banner mono" role="note">
        {{ __("Draft preview — visitors can't see this project until it is published in the dashboard.") }}
      </div>
    @endif

    <div class="container">
      <nav class="page__crumbs mono" aria-label="{{ __('Breadcrumb') }}">
        <a class="link-underline" href="{{ localized_route('home') }}">{{ __('Home') }}</a>
        <span aria-hidden="true">/</span>
        <a class="link-underline" href="{{ localized_route('projects.index') }}">{{ __('Projects') }}</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ $project->title }}</span>
      </nav>

      <header class="section-head page__head">
        <span class="section-label"><span class="idx">{{ $project->year ?: '—' }}</span> {{ __('CASE STUDY') }}</span>
        <h1 class="section-title page__title" id="project-title" data-reveal="lines">{{ $project->title }}</h1>
        @if ($project->role)
          <p class="section-intro" data-reveal="up" data-reveal-delay="0.1">{{ $project->role }}</p>
        @endif
      </header>

      <dl class="project__facts mono" data-reveal="up" data-reveal-delay="0.12">
        @if ($project->client)
          <div><dt>{{ __('Client') }}</dt><dd>{{ $project->client }}</dd></div>
        @endif
        @if ($project->year)
          <div><dt>{{ __('Year') }}</dt><dd>{{ $project->year }}</dd></div>
        @endif
        @if (! empty($project->tags))
          <div class="project__facts-stack">
            <dt>{{ __('Stack') }}</dt>
            <dd>
              <ul class="work__tags">
                @foreach ($project->tags as $tag)
                  <li class="tag{{ $loop->first ? ' tag--accent' : '' }}">{{ $tag }}</li>
                @endforeach
              </ul>
            </dd>
          </div>
        @endif
      </dl>

      @if ($project->live_url || $project->repo_url)
        <p class="project__links" data-reveal="up" data-reveal-delay="0.14">
          @if ($project->live_url)
            <a class="btn btn--primary" href="{{ $project->live_url }}" target="_blank" rel="noopener noreferrer">
              {{ __('Visit live site') }} <span class="arrow" aria-hidden="true">&#8599;</span>
            </a>
          @endif
          @if ($project->repo_url)
            <a class="btn btn--ghost" href="{{ $project->repo_url }}" target="_blank" rel="noopener noreferrer">
              {{ __('Source code') }} <span class="arrow" aria-hidden="true">&#8599;</span>
            </a>
          @endif
        </p>
      @endif

      <div class="work__visual project__visual" data-type="{{ $project->display_visual }}" data-reveal="scale" aria-hidden="true">
        @include('sections.work.visual', ['project' => $project, 'lazy' => false])
      </div>
    </div>

    <div class="container container--narrow">
      <div class="prose" data-reveal="up">
        @if ($project->summary)
          <p class="project__summary">{{ $project->summary }}</p>
        @endif
        {!! safe_markdown($project->description) !!}
      </div>
    </div>

    @if ($project->images->isNotEmpty())
      {{-- Screenshot gallery (Dashboard → Projects → Edit → Gallery). Without
           JavaScript each image opens on its own; with it, in a lightbox (core/lightbox.js). --}}
      <div class="container">
        <section class="project__gallery" aria-labelledby="gallery-title">
          <h2 class="project__gallery-title mono" id="gallery-title"><span class="idx">//</span> {{ __('Screenshots') }}</h2>
          <ul class="project__gallery-grid" data-reveal-group data-reveal-stagger="0.05" role="list">
            @foreach ($project->images as $image)
              <li>
                <figure class="project__shot">
                  <a href="{{ $image->url }}" data-lightbox="project" data-caption="{{ $image->caption }}">
                    <img src="{{ $image->url }}" alt="{{ $image->caption ?: $project->title.' — '.__('screenshot :number', ['number' => $loop->iteration]) }}" loading="lazy" decoding="async" width="800" height="500" />
                  </a>
                  @if ($image->caption)
                    <figcaption>{{ $image->caption }}</figcaption>
                  @endif
                </figure>
              </li>
            @endforeach
          </ul>
        </section>
      </div>
    @endif

    <div class="container container--narrow">

      <nav class="page__pager mono" aria-label="{{ __('More projects') }}">
        @if ($previous)
          <a class="page__pager-link" href="{{ localized_route('projects.show', $previous) }}" rel="prev">
            <span class="page__pager-dir">{{ __('← Previous') }}</span>
            <span class="page__pager-title">{{ $previous->title }}</span>
          </a>
        @else
          <span></span>
        @endif
        @if ($next)
          <a class="page__pager-link page__pager-link--next" href="{{ localized_route('projects.show', $next) }}" rel="next">
            <span class="page__pager-dir">{{ __('Next →') }}</span>
            <span class="page__pager-title">{{ $next->title }}</span>
          </a>
        @endif
      </nav>

      <p class="project__cta">
        <a class="btn btn--ghost" href="{{ localized_route('projects.index') }}">{{ __('← All projects') }}</a>
        <a class="btn btn--primary" href="{{ localized_route('home') }}#contact">{{ __('Start a project like this') }} <span class="arrow" aria-hidden="true">&rarr;</span></a>
      </p>
    </div>
  </article>
@endsection
