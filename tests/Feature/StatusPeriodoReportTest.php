<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class StatusPeriodoReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Gate::define('admin', fn ($user) => true);
        Gate::define('sai', fn ($user) => true);
        Gate::define('stl', fn ($user) => true);
        Gate::define('ambos', fn ($user) => true);
        $this->actingAs(User::factory()->create());
    }

    public function test_status_report_classifies_tombados_and_suggestions(): void
    {
        DB::table('itens')->insert([
            [
                'titulo' => 'Aguardando',
                'status' => 'Tombado',
                'tombo' => 100,
                'data_tombamento' => '2026-01-10',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'titulo' => 'Processando',
                'status' => 'Em Processamento Técnico',
                'tombo' => 101,
                'data_tombamento' => '2026-01-11',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'titulo' => 'Processado',
                'status' => 'Processado',
                'tombo' => 102,
                'data_tombamento' => '2026-02-10',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'titulo' => 'Sugestao',
                'status' => 'Processado',
                'tombo' => null,
                'data_tombamento' => '2026-02-11',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $response = $this->get('/relatorios/status_periodo?data_campo=tombamento&data_inicio=2026-01-01&data_fim=2026-12-31');

        $response->assertOk()
            ->assertSee('Tombados, Em Processamento e Processados')
            ->assertSee('TOTAL')
            ->assertSee('4</td>', false);
    }

    public function test_month_report_omits_sem_data_with_date_filter(): void
    {
        DB::table('itens')->insert([
            'titulo' => 'Sem data',
            'status' => 'Tombado',
            'tombo' => 200,
            'data_tombamento' => null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get('/relatorios/status_periodo?data_campo=tombamento&data_inicio=2026-01-01&data_fim=2026-12-31&periodo=mes')
            ->assertOk()
            ->assertDontSee('Sem data');
    }

    public function test_pdf_route_returns_download_with_filters(): void
    {
        $response = $this->get('/relatorios/status_periodo/pdf?data_campo=tombamento&data_inicio=2026-01-01&data_fim=2026-12-31');

        $response->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=relatorio-status_periodo.pdf');
    }
}
