{{--
    Dashboard → Projects → Edit: the screenshot gallery, under the project form.
    Each action is its own small form (Admin\ProjectGalleryController), so it
    works without JavaScript. $record is the project.
--}}
@php
    $images = $record->images()->get();
    $canEdit = auth()->user()->can('projects.update');
@endphp

<section class="panel gallery-admin" id="gallery" aria-labelledby="gallery-title">
  <div class="panel__head">
    <h2 class="panel__title" id="gallery-title">Gallery</h2>
    <span class="mono hint">{{ $images->count() }} / {{ \App\Models\ProjectImage::MAX_PER_PROJECT }}</span>
  </div>
  <p class="form-help">Screenshots shown on the project's page under the write-up; visitors can click them to see them large. The cover image above stays the main picture.</p>

  @error('images', 'gallery')<p class="form-error" role="alert">{{ $message }}</p>@enderror
  @foreach ($errors->getBag('gallery')->get('images.*') as $messages)
    <p class="form-error" role="alert">{{ $messages[0] }}</p>
  @endforeach
  @error('caption', 'gallery')<p class="form-error" role="alert">{{ $message }}</p>@enderror

  @if ($canEdit && $images->count() < \App\Models\ProjectImage::MAX_PER_PROJECT)
    <form class="gallery-admin__upload" method="POST" action="{{ route('admin.projects.images.store', $record->id) }}" enctype="multipart/form-data">
      @csrf
      <label class="form-label" for="gallery-images">Add images</label>
      <input class="input input--file" type="file" id="gallery-images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required>
      <button class="btn btn--primary btn--sm" type="submit">@include('admin.partials.icon', ['name' => 'plus']) Upload</button>
      <p class="form-help">JPG, PNG or WebP, up to 4 MB each, up to 12 at a time. Large images are made web-sized automatically.</p>
    </form>
  @endif

  @if ($images->isEmpty())
    <p class="hint">No gallery images yet.</p>
  @else
    <ol class="gallery-admin__list">
      @foreach ($images as $image)
        <li class="gallery-admin__item">
          <a href="{{ $image->url }}" target="_blank" rel="noopener" class="gallery-admin__thumb">
            <img src="{{ $image->url }}" alt="{{ $image->caption ?: 'Gallery image '.$loop->iteration }}" loading="lazy">
          </a>

          @if ($canEdit)
            <form class="gallery-admin__caption" method="POST" action="{{ route('admin.projects.images.update', [$record->id, $image->id]) }}">
              @csrf
              @method('PATCH')
              <label class="sr-only" for="caption-{{ $image->id }}">Caption of image {{ $loop->iteration }}</label>
              <input class="input" id="caption-{{ $image->id }}" name="caption" value="{{ $image->caption }}" maxlength="200" placeholder="Caption, e.g. The booking calendar">
              <label class="sr-only" for="caption-ar-{{ $image->id }}">Arabic caption of image {{ $loop->iteration }}</label>
              <input class="input" id="caption-ar-{{ $image->id }}" name="caption_ar" value="{{ $image->caption_ar }}" maxlength="200" dir="rtl" lang="ar" placeholder="التعليق بالعربية (اختياري)">
              <button class="btn btn--ghost btn--sm" type="submit">Save</button>
            </form>

            <div class="gallery-admin__actions">
              @unless ($loop->first)
                <form method="POST" action="{{ route('admin.projects.images.move', [$record->id, $image->id]) }}">
                  @csrf
                  <input type="hidden" name="direction" value="up">
                  <button class="icon-btn" type="submit" aria-label="Move image {{ $loop->iteration }} earlier">@include('admin.partials.icon', ['name' => 'arrow-up'])</button>
                </form>
              @endunless
              @unless ($loop->last)
                <form method="POST" action="{{ route('admin.projects.images.move', [$record->id, $image->id]) }}">
                  @csrf
                  <input type="hidden" name="direction" value="down">
                  <button class="icon-btn" type="submit" aria-label="Move image {{ $loop->iteration }} later">@include('admin.partials.icon', ['name' => 'arrow-down'])</button>
                </form>
              @endunless
              <form method="POST" action="{{ route('admin.projects.images.destroy', [$record->id, $image->id]) }}" data-confirm="Remove this image from the gallery? This cannot be undone.">
                @csrf
                @method('DELETE')
                <button class="icon-btn icon-btn--danger" type="submit" aria-label="Remove image {{ $loop->iteration }}">@include('admin.partials.icon', ['name' => 'trash'])</button>
              </form>
            </div>
          @else
            <p class="gallery-admin__caption-text">{{ $image->caption ?: '—' }}</p>
          @endif
        </li>
      @endforeach
    </ol>
  @endif
</section>
