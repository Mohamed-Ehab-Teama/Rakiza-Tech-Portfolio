{{--
    partials/language-switch.blade.php — links to THIS page in the site's other
    languages (config/locales.php): "العربية" on the English site, "English"
    on the Arabic one. Used in the nav, the mobile menu and the footer;
    pass ['class' => '…'] to style it like the links around it.
--}}
@foreach (\App\Support\Locales::all() as $code => $language)
  @continue($code === app()->getLocale())
  <a class="{{ $class ?? 'lang-switch mono' }}" href="{{ current_url_in($code) }}" hreflang="{{ $code }}" lang="{{ $code }}" dir="{{ $language['dir'] }}"
     title="{{ __('Read this page in :language', ['language' => $language['native']]) }}">{{ $language['native'] }}</a>
@endforeach
