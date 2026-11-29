<?php

namespace Tests\Feature;

use App\Models\ParentTestimonial;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ParentTestimonialApiTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $user = User::factory()->create();
        UserRole::create([
            'user_id' => $user->id,
            'role' => 'admin',
        ]);
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_parent_testimonials_table_has_expected_columns(): void
    {
        $columns = Schema::getColumnListing('parent_testimonials');

        foreach (['id', 'student_id', 'parent_name', 'parent_image', 'testimonial', 'is_active', 'created_at', 'updated_at'] as $col) {
            $this->assertContains($col, $columns);
        }

        $this->assertNotContains('display_order', $columns);
    }

    public function test_admin_can_crud_and_toggle_parent_testimonial(): void
    {
        Storage::fake('r2');
        $this->actingAsAdmin();

        $create = $this->post('/api/admin/parent-testimonials', [
            'parent_name' => 'Sita Devi Sharma',
            'testimonial' => 'Wonderful teachers and a caring learning environment.',
            'parent_image' => UploadedFile::fake()->image('parent.jpg'),
            'is_active' => true,
        ], ['Accept' => 'application/json']);

        $create->assertCreated()
            ->assertJsonPath('testimonial.parentName', 'Sita Devi Sharma')
            ->assertJsonPath('testimonial.isActive', true);

        $id = $create->json('testimonial.id');
        $storedPath = ParentTestimonial::firstOrFail()->parent_image;
        $this->assertNotNull($storedPath);
        Storage::disk('r2')->assertExists($storedPath);

        $this->getJson('/api/admin/parent-testimonials')
            ->assertOk()
            ->assertJsonCount(1, 'testimonials')
            ->assertJsonPath('counts.active', 1);

        $this->patchJson("/api/admin/parent-testimonials/{$id}/toggle")
            ->assertOk()
            ->assertJsonPath('testimonial.isActive', false);

        $this->getJson('/api/public/homepage')
            ->assertOk()
            ->assertJsonCount(0, 'parentTestimonials');

        $this->post("/api/admin/parent-testimonials/{$id}", [
            '_method' => 'PUT',
            'parent_name' => 'Sita Sharma',
            'testimonial' => 'Updated testimonial text.',
            'is_active' => true,
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('testimonial.parentName', 'Sita Sharma')
            ->assertJsonPath('testimonial.isActive', true);

        $this->getJson('/api/public/homepage')
            ->assertOk()
            ->assertJsonCount(1, 'parentTestimonials')
            ->assertJsonPath('parentTestimonials.0.parentName', 'Sita Sharma');

        $this->deleteJson("/api/admin/parent-testimonials/{$id}")
            ->assertOk()
            ->assertJsonPath('deleted', true);

        $this->assertSame(0, ParentTestimonial::count());
    }
}
