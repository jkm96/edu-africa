<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Institution;
use App\Models\Location;
use App\Models\Program;
use App\Models\Tag;
use App\Utils\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_institution_filter_narrows_the_list(): void
    {
        $match = Institution::factory()->create([
            'type' => 'vocational', 'ownership_type' => 'ngo', 'accreditation_status' => 'unknown',
            'location_id' => Location::factory()->create(['country' => 'RW', 'region' => 'East', 'city' => 'Rwamagana'])->id,
        ]);
        $match->tags()->attach(Tag::factory()->create(['slug' => 'stem']));
        Institution::factory()->create(['location_id' => Location::factory()->create(['country' => 'KE'])->id]);

        $filters = [
            'type=vocational', 'ownership_type=ngo', 'accreditation_status=unknown', 'country=RW',
            'region=East', 'city=Rwamagana', 'tag=stem', 'location=rwanda',
        ];

        foreach ([...$filters, implode('&', $filters)] as $query) {
            $this->getJson("/api/v1/institutions?{$query}")
                ->assertOk()
                ->assertJsonPath('data.data.*.id', [$match->id]);
        }

        foreach (['country=Rwanda', 'type=nonsense', 'sort=email', 'include=revisions', 'updated_since=never'] as $query) {
            $this->getJson("/api/v1/institutions?{$query}")->assertStatus(422);
        }
    }

    public function test_it_sorts_includes_and_syncs(): void
    {
        $old = Institution::factory()->create(['name' => 'B', 'updated_at' => now()->subDays(10)]);
        $new = Institution::factory()->create(['name' => 'A']);
        $ids = fn (string $query) => $this->getJson("/api/v1/institutions?{$query}")->assertOk()->json('data.data.*.id');

        $this->assertSame([$new->id, $old->id], $ids('sort=name'));
        $this->assertSame([$old->id, $new->id], $ids('sort=-name'));

        $since = 'updated_since='.urlencode(now()->subDay()->toIso8601String());
        $this->assertSame([$new->id], $ids($since));

        // A change to a contact counts as a change to the institution.
        Contact::factory()->create(['institution_id' => $old->id]);
        $this->assertCount(2, $ids($since));

        $this->getJson('/api/v1/institutions')->assertJsonMissingPath('data.data.0.tags');
        $this->getJson('/api/v1/institutions?include=tags,contacts')->assertJsonPath('data.data.0.tags', []);
    }

    public function test_the_detail_page_has_programs_contacts_and_tags(): void
    {
        $program = Program::factory()->create();
        Contact::factory()->create(['institution_id' => $program->institution_id]);

        $this->getJson("/api/v1/institutions/{$program->institution_id}")
            ->assertOk()
            ->assertJsonPath('data.programs.0.id', $program->id)
            ->assertJsonCount(1, 'data.contacts')
            ->assertJsonPath('data.tags', []);
    }

    public function test_contacts_are_managed_within_their_institution(): void
    {
        $this->actingAsRole(UserRole::MODERATOR);
        $institution = Institution::factory()->create();
        $url = "/api/v1/institutions/{$institution->slug}/contacts";

        $this->postJson($url, ['type' => 'email', 'label' => 'Admissions', 'value' => 'not-an-email'])->assertStatus(422);
        $id = $this->postJson($url, ['type' => 'phone', 'label' => 'Admissions', 'value' => '+254700000000'])
            ->assertCreated()->json('data.id');
        $this->patchJson("{$url}/{$id}", ['type' => 'email'])->assertStatus(422);
        $this->patchJson("{$url}/{$id}", ['label' => 'Office'])->assertOk()->assertJsonPath('data.label', 'Office');

        $other = Institution::factory()->create();
        $this->getJson("/api/v1/institutions/{$other->id}/contacts/{$id}")->assertNotFound();
        $this->deleteJson("/api/v1/institutions/{$other->id}/contacts/{$id}")->assertNotFound();

        $this->deleteJson("{$url}/{$id}")->assertOk();
        $this->getJson($url)->assertOk()->assertJsonPath('data', []);
    }

    public function test_tags_are_created_and_assigned(): void
    {
        $this->actingAsRole(UserRole::MODERATOR);
        $institution = Institution::factory()->create();

        $tag = $this->postJson('/api/v1/tags', ['name' => 'STEM', 'slug' => 'stem'])->assertCreated()->json('data.id');
        $this->postJson('/api/v1/tags', ['name' => 'STEM', 'slug' => 'stem'])->assertStatus(422);
        $this->putJson("/api/v1/tags/{$tag}", ['name' => 'Science', 'slug' => 'stem'])->assertOk();

        $this->putJson("/api/v1/institutions/{$institution->id}/tags", ['tags' => ['stem']])
            ->assertOk()->assertJsonPath('data.0.name', 'Science');
        $this->putJson("/api/v1/institutions/{$institution->id}/tags", ['tags' => ['missing']])->assertStatus(422);
        $this->putJson("/api/v1/institutions/{$institution->id}/tags", ['tags' => []])->assertOk()->assertJsonPath('data', []);

        $this->deleteJson("/api/v1/tags/{$tag}")->assertForbidden();
        $this->actingAsRole(UserRole::ADMIN);
        $this->deleteJson("/api/v1/tags/{$tag}")->assertOk();
    }

    public function test_reference_data_is_listed(): void
    {
        $this->getJson('/api/v1/countries')->assertOk()->assertJsonFragment(['code' => 'KE', 'name' => 'Kenya']);
        $this->getJson('/api/v1/reference')->assertOk()->assertJsonPath('data.program_mode.0', 'full_time');
    }

    public function test_unchanged_reads_return_304_and_private_data_is_not_cached(): void
    {
        $etag = $this->getJson('/api/v1/tags')->assertOk()->headers->get('ETag');
        $this->assertNotNull($etag);
        $this->getJson('/api/v1/tags', ['If-None-Match' => $etag])->assertStatus(304);

        Tag::factory()->create();
        $this->getJson('/api/v1/tags', ['If-None-Match' => $etag])->assertOk();

        $this->actingAsRole(UserRole::MODERATOR);
        $this->assertStringContainsString('private', $this->getJson('/api/v1/admin/submissions')->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('public', $this->getJson('/api/v1/tags/999')->assertNotFound()->headers->get('Cache-Control'));
    }

    public function test_the_dataset_is_exported(): void
    {
        Storage::fake('local');
        $this->getJson('/api/v1/exports/institutions.csv')->assertNotFound();

        $program = Program::factory()->create();
        $program->institution->update(['name' => '=HYPERLINK("x")', 'phone' => '+254 700 000000']);
        Program::factory()->create()->institution->delete();

        $this->artisan('data:export')->assertSuccessful();

        $csv = Storage::disk('local')->get('exports/institutions.csv');
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString("'+254", $csv);

        $institutions = json_decode(Storage::disk('local')->get('exports/institutions.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(['=HYPERLINK("x")'], array_column($institutions, 'name'));
        $this->assertCount(1, json_decode(Storage::disk('local')->get('exports/programs.json'), true));

        $this->get('/api/v1/exports/institutions.csv')->assertOk()->assertDownload('institutions.csv');
        $this->get('/api/v1/exports/users.csv')->assertNotFound();
    }

    public function test_the_seeder_runs(): void
    {
        $this->seed();
        $this->assertGreaterThanOrEqual(3, Institution::count());
    }
}
