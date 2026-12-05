<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesAcademicData;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use CreatesAcademicData;
    use RefreshDatabase;

    public function test_missing_page_uses_the_styled_404_page(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Kembali ke Beranda')
            ->assertSee(url('/'), false);
    }

    public function test_forbidden_page_uses_the_styled_403_page(): void
    {
        $teacher = $this->makeTeacher();

        $this->actingAs($teacher)
            ->get(route('student.dashboard'))
            ->assertForbidden()
            ->assertSee('Akses ditolak');
    }
}
