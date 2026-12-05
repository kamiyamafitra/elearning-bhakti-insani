<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValidationLanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_app_speaks_indonesian_by_default(): void
    {
        $this->assertSame('id', config('app.locale'));
    }

    public function test_built_in_validation_messages_are_in_indonesian_with_form_field_names(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->from(route('admin.subjects.create'))
            ->followingRedirects()
            ->post(route('admin.subjects.store'), ['code' => '', 'name' => ''])
            ->assertSee('Kode wajib diisi.')
            ->assertSee('Nama wajib diisi.')
            ->assertDontSee('field is required');
    }

    public function test_wildcard_fields_use_their_indonesian_names(): void
    {
        $errors = validator(
            ['schedules' => [['start_time' => '9 pagi']]],
            ['schedules.*.start_time' => ['date_format:H:i']],
        )->errors();

        $this->assertSame('Jam mulai harus sesuai format H:i.', $errors->first('schedules.0.start_time'));
    }

    public function test_conditional_messages_name_the_choice_as_the_form_shows_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->from(route('admin.announcements.create'))
            ->followingRedirects()
            ->post(route('admin.announcements.store'), [
                'title' => 'Rapat',
                'content' => 'Rapat orang tua.',
                'visibility' => 'class',
            ])
            ->assertSee('Kelas wajib diisi jika visibilitas bernilai &quot;Berdasarkan Kelas&quot;.', false)
            ->assertDontSee('bernilai class');
    }
}
