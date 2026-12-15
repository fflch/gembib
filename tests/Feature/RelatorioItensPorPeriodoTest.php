<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RelatorioItensPorPeriodoTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_counts_items_created_within_the_selected_period_inclusively(): void
    {
        Gate::define('admin', fn ($user) => true);
        Gate::define('sai', fn ($user) => true);
        Gate::define('stl', fn ($user) => true);
        Gate::define('ambos', fn ($user) => true);
        $this->actingAs(User::factory()->create());

        DB::table('itens')->insert([
            ['titulo' => 'Item inicial', 'status' => 'Sugestão', 'created_at' => '2026-01-01 00:00:00', 'updated_at' => '2026-01-01 00:00:00'],
            ['titulo' => 'Item final', 'status' => 'Sugestão', 'created_at' => '2026-01-31 23:59:59', 'updated_at' => '2026-01-31 23:59:59'],
            ['titulo' => 'Item anterior', 'status' => 'Sugestão', 'created_at' => '2025-12-31 23:59:59', 'updated_at' => '2025-12-31 23:59:59'],
            ['titulo' => 'Item posterior', 'status' => 'Sugestão', 'created_at' => '2026-02-01 00:00:00', 'updated_at' => '2026-02-01 00:00:00'],
        ]);

        $this->post(route('relatorios.itens-por-periodo'), [
            'data_inicio' => '2026-01-01',
            'data_fim' => '2026-01-31',
        ])
            ->assertOk()
            ->assertSee('Quantidade de itens inseridos no período:')
            ->assertSee('>2</strong>', false);
    }
}
