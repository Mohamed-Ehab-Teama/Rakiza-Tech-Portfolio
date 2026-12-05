{{--
    sections/testimonials.blade.php — "What clients say": a row of client logos
    (Dashboard → Client logos) and quote cards (Dashboard → Testimonials).
    Shown when at least one of the two is published (home.blade.php).
--}}
      <section class="testimonials section section--alt" id="testimonials" aria-labelledby="testimonials-title">
        <span class="ghost-index testimonials__ghost" aria-hidden="true">&ldquo;</span>

        <div class="container">
          <header class="section-head">
            <span class="section-label"><span class="idx">//</span> {{ __('CLIENTS') }}</span>
            <h2 class="section-title" id="testimonials-title" data-reveal="lines">{{ setting('testimonials_title') }}</h2>
            @if (setting('testimonials_intro'))
              <p class="section-intro" data-reveal="up" data-reveal-delay="0.1">{{ setting('testimonials_intro') }}</p>
            @endif
          </header>

          @if ($clients->isNotEmpty())
            <div class="testimonials__clients" data-reveal="up">
              @if (setting('clients_label'))
                <p class="testimonials__clients-label mono">{{ setting('clients_label') }}</p>
              @endif
              <ul class="testimonials__logos" role="list">
                @foreach ($clients as $client)
                  <li class="testimonials__logo">
                    @if ($client->url)<a href="{{ $client->url }}" target="_blank" rel="noopener noreferrer">@endif
                    @if ($client->logo_url)
                      <img src="{{ $client->logo_url }}" alt="{{ $client->name }}" loading="lazy" decoding="async" height="40" />
                    @else
                      <span class="testimonials__logo-name display">{{ $client->name }}</span>
                    @endif
                    @if ($client->url)</a>@endif
                  </li>
                @endforeach
              </ul>
            </div>
          @endif

          @if ($testimonials->isNotEmpty())
            <div class="testimonials__grid" data-reveal-group data-reveal-stagger="0.08" role="list">
              @foreach ($testimonials as $testimonial)
                <figure class="card card--spotlight testimonials__card" role="listitem">
                  @if ($testimonial->rating)
                    <p class="testimonials__stars" aria-label="{{ __(':rating out of 5 stars', ['rating' => $testimonial->rating]) }}">
                      @for ($i = 1; $i <= 5; $i++)
                        <span class="{{ $i <= $testimonial->rating ? 'is-on' : '' }}" aria-hidden="true">★</span>
                      @endfor
                    </p>
                  @endif

                  <blockquote class="testimonials__quote">
                    <p>{{ $testimonial->quote }}</p>
                  </blockquote>

                  <figcaption class="testimonials__who">
                    @if ($testimonial->photo_url)
                      <img class="testimonials__avatar" src="{{ $testimonial->photo_url }}" alt="" loading="lazy" decoding="async" width="44" height="44" />
                    @else
                      <span class="testimonials__avatar testimonials__avatar--initials mono" aria-hidden="true">{{ $testimonial->initials }}</span>
                    @endif
                    <span>
                      <span class="testimonials__name">{{ $testimonial->name }}</span>
                      @if ($testimonial->byline)
                        <span class="testimonials__byline mono">{{ $testimonial->byline }}</span>
                      @endif
                    </span>
                  </figcaption>
                </figure>
              @endforeach
            </div>
          @endif
        </div>
      </section>
