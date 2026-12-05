{{--
    partials/js-i18n.blade.php — the texts the scripts in public/js write on the
    page themselves (menu button, contact form messages, image viewer…), in
    the page's language. Scripts read them with t("…") from core/utils.js.
    English pages need nothing: the scripts already contain the English text.
    When a script gets a new text, add it here and to lang/ar.json.
--}}
@if (app()->getLocale() !== \App\Support\Locales::default())
  @php
    $jsTexts = [
        'Open menu', 'Close menu',
        'Image viewer', 'Close', 'Previous image', 'Next image',
        'Local time (:zone)', 'Local time :zone',
        'name is required', 'a valid email is required', 'a phone number has digits, spaces and + only',
        'choose from the list', "message can't be empty",
        "couldn't send — fix the highlighted field.", "couldn't send — fix the :count highlighted fields.",
        'packaging message…', 'sending…', "message sent. We'll get back to you within 24h.",
        'please check the form and try again.', 'too many messages — please try again in a few minutes.',
        'this page expired — refresh it and send again.', 'something went wrong on our side — please email us instead.',
        "couldn't reach the server — check your connection and try again.",
    ];
  @endphp
  <script>window.APP_I18N = @json(collect($jsTexts)->mapWithKeys(fn ($text) => [$text => __($text)]), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);</script>
@endif
