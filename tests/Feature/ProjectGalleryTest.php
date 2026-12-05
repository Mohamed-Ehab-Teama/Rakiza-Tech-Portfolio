<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * A project's screenshot gallery: managed on the project's edit page,
 * shown on /projects/{slug}.
 */
class ProjectGalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_images_can_be_uploaded_captioned_reordered_and_removed(): void
    {
        $editor = $this->userWithRole('Editor');
        $project = Project::factory()->create(['title' => 'Clinic Booking']);

        $this->actingAs($editor)->get("/admin/projects/{$project->id}/edit")->assertOk()->assertSee('id="gallery"', false);

        $this->actingAs($editor)->post("/admin/projects/{$project->id}/images", [
            'images' => [UploadedFile::fake()->image('a.png', 2400, 1500), UploadedFile::fake()->image('b.jpg', 800, 500)],
        ])->assertRedirect("/admin/projects/{$project->id}/edit#gallery");

        [$first, $second] = $project->images()->get()->all();
        Storage::disk('public')->assertExists([$first->path, $second->path]);
        $this->assertSame(1600, getimagesizefromstring(Storage::disk('public')->get($first->path))[0]);   // made web-sized
        $this->assertDatabaseHas('activity_logs', ['description' => 'Added 2 images to the gallery of project "Clinic Booking"']);

        $this->actingAs($editor)->patch("/admin/projects/{$project->id}/images/{$second->id}", ['caption' => 'The booking calendar']);
        $this->assertSame('The booking calendar', $second->fresh()->caption);

        $this->actingAs($editor)->post("/admin/projects/{$project->id}/images/{$second->id}/move", ['direction' => 'up']);
        $this->assertSame([$second->id, $first->id], $project->images()->pluck('id')->all());

        $this->actingAs($editor)->delete("/admin/projects/{$project->id}/images/{$second->id}");
        $this->assertModelMissing($second);
        Storage::disk('public')->assertMissing($second->path);   // the file is gone too
    }

    public function test_uploads_are_validated_and_limited(): void
    {
        $admin = $this->superAdmin();
        $project = Project::factory()->create();

        $this->actingAs($admin)->post("/admin/projects/{$project->id}/images", [
            'images' => [UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrorsIn('gallery', 'images.0');

        ProjectImage::factory()->count(ProjectImage::MAX_PER_PROJECT)->for($project)->create();
        $this->actingAs($admin)->post("/admin/projects/{$project->id}/images", [
            'images' => [UploadedFile::fake()->image('one-too-many.png')],
        ])->assertSessionHasErrorsIn('gallery', 'images');

        $this->assertSame(ProjectImage::MAX_PER_PROJECT, $project->images()->count());
    }

    public function test_an_image_of_another_project_cannot_be_touched(): void
    {
        $admin = $this->superAdmin();
        [$mine, $other] = Project::factory()->count(2)->create();
        $image = ProjectImage::factory()->for($other)->create();

        $this->actingAs($admin)->delete("/admin/projects/{$mine->id}/images/{$image->id}")->assertNotFound();
        $this->assertModelExists($image);
    }

    public function test_viewers_cannot_change_the_gallery(): void
    {
        $viewer = $this->userWithRole('Viewer');
        $image = ProjectImage::factory()->create();

        $this->actingAs($viewer)->delete("/admin/projects/{$image->project_id}/images/{$image->id}")->assertForbidden();
        $this->actingAs($viewer)->post("/admin/projects/{$image->project_id}/images", [])->assertForbidden();
    }

    public function test_deleting_a_project_deletes_its_gallery_files(): void
    {
        $admin = $this->superAdmin();
        $project = Project::factory()->create();
        $image = ProjectImage::factory()->for($project)->create(['path' => 'projects/gallery/x.jpg']);
        Storage::disk('public')->put('projects/gallery/x.jpg', 'image');

        $this->actingAs($admin)->delete("/admin/projects/{$project->id}")->assertRedirect('/admin/projects');

        $this->assertModelMissing($image);
        Storage::disk('public')->assertMissing('projects/gallery/x.jpg');
    }

    public function test_the_project_page_shows_the_gallery_in_order(): void
    {
        $project = Project::factory()->create(['is_published' => true, 'title' => 'Parking']);
        ProjectImage::factory()->for($project)->create(['caption' => 'Second shot', 'sort_order' => 2]);
        ProjectImage::factory()->for($project)->create(['caption' => 'First <shot>', 'sort_order' => 1]);

        $this->get("/projects/{$project->slug}")
            ->assertOk()
            ->assertSee('Screenshots')
            ->assertSeeInOrder(['First &lt;shot&gt;', 'Second shot'], false)
            ->assertSee('data-lightbox="project"', false);

        $bare = Project::factory()->create(['is_published' => true]);
        $this->get("/projects/{$bare->slug}")->assertOk()->assertDontSee('Screenshots');
    }
}
