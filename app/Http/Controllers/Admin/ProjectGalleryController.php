<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\ProjectImage;
use App\Support\ImageOptimizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Dashboard → Projects → Edit → "Gallery": a project's screenshots.
 * Adding, captioning, re-ordering and removing them counts as editing the
 * project (projects.update). Shown on the project's public page.
 */
class ProjectGalleryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('can:projects.update')];
    }

    /** Upload one or more images (each becomes web-sized, see ImageOptimizer). */
    public function store(Request $request, Project $project): RedirectResponse
    {
        $request->validateWithBag('gallery', [
            'images' => ['required', 'array', 'max:12'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'images.required' => 'Choose one or more images to add.',
            'images.max' => 'Add at most 12 images at a time.',
            'images.*.image' => 'Every file must be an image (JPG, PNG or WebP).',
            'images.*.mimes' => 'Every file must be a JPG, PNG or WebP image.',
            'images.*.max' => 'Each image may be at most 4 MB.',
        ]);

        $files = $request->file('images');
        if ($project->images()->count() + count($files) > ProjectImage::MAX_PER_PROJECT) {
            throw ValidationException::withMessages([
                'images' => 'A project can have at most '.ProjectImage::MAX_PER_PROJECT.' gallery images.',
            ])->errorBag('gallery');
        }

        foreach ($files as $file) {
            $project->images()->create([
                'path' => app(ImageOptimizer::class)->store($file, 'projects/gallery'),
            ]);
        }

        $count = count($files);
        ActivityLog::record('updated', $project, ['gallery'], "Added {$count} ".str('image')->plural($count)." to the gallery of project \"{$project->title}\"");

        return $this->back($project, "{$count} ".str('image')->plural($count).' added. Add a caption to each one: it is also what Google and screen readers read.');
    }

    /** Save a caption (and its Arabic twin; empty = the English caption on the Arabic site). */
    public function update(Request $request, Project $project, ProjectImage $image): RedirectResponse
    {
        $this->ensureBelongs($project, $image);
        $data = $request->validateWithBag('gallery', [
            'caption' => ['nullable', 'string', 'max:200'],
            'caption_ar' => ['nullable', 'string', 'max:200'],
        ]);

        $image->update(['caption' => $data['caption'] ?? null, 'caption_ar' => $data['caption_ar'] ?? null]);

        return $this->back($project, 'Caption saved.');
    }

    /** Move an image one place earlier ("up") or later ("down"). */
    public function move(Request $request, Project $project, ProjectImage $image): RedirectResponse
    {
        $this->ensureBelongs($project, $image);
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        $images = $project->images()->get()->values();
        $index = $images->search(fn (ProjectImage $i) => $i->is($image));
        $swap = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index !== false && isset($images[$swap])) {
            DB::transaction(function () use ($images, $index, $swap) {
                // Re-number the whole gallery 1, 2, 3… with the two swapped.
                $order = $images->all();
                [$order[$index], $order[$swap]] = [$order[$swap], $order[$index]];
                foreach (array_values($order) as $position => $item) {
                    $item->update(['sort_order' => $position + 1]);
                }
            });
        }

        return $this->back($project, 'New order saved.');
    }

    public function destroy(Project $project, ProjectImage $image): RedirectResponse
    {
        $this->ensureBelongs($project, $image);
        $image->delete();   // also deletes the file (ProjectImage::booted)

        ActivityLog::record('updated', $project, ['gallery'], "Removed an image from the gallery of project \"{$project->title}\"");

        return $this->back($project, 'Image removed.');
    }

    private function ensureBelongs(Project $project, ProjectImage $image): void
    {
        abort_unless($image->project_id === $project->id, 404);
    }

    private function back(Project $project, string $message): RedirectResponse
    {
        return redirect()->to(route('admin.projects.edit', $project->id).'#gallery')->with('success', $message);
    }
}
