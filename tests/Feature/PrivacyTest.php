<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Candidate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_carry_safety_headers(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'same-origin');
    }

    public function test_candidate_names_and_photos_stay_here(): void
    {
        Storage::fake(Attachment::DISK);
        $this->seed();
        $candidate = Candidate::query()->firstOrFail();
        Storage::disk(Attachment::DISK)->put('candidates/face.jpg', 'x');
        $candidate->update(['photo_path' => 'candidates/face.jpg']);
        $this->actingAs(User::query()->where('email', 'admin@openats.test')->firstOrFail());

        foreach (['/candidates', "/candidates/{$candidate->id}", '/dashboard'] as $url) {
            $html = $this->get($url)->assertSuccessful()->getContent();
            $this->assertStringNotContainsString('ui-avatars.com', $html);
            $this->assertStringNotContainsString('/storage/candidates/face.jpg"', $html);
        }

        // Without a valid signature the photo is refused.
        $this->get('/storage/candidates/face.jpg')->assertForbidden();
    }

    public function test_svg_pictures_are_not_accepted(): void
    {
        $this->assertNotContains('image/svg+xml', Attachment::PICTURES);

        // Every picture field must use the shared list.
        foreach (glob(app_path('Filament').'/{,*/,*/*/,*/*/*/}*.php', GLOB_BRACE) as $file) {
            $this->assertDoesNotMatchRegularExpression('/->image\(\)(?!\s*->acceptedFileTypes)/', file_get_contents($file), $file);
        }
    }
}
