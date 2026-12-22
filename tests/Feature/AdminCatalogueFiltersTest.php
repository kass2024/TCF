<?php

namespace Tests\Feature;

use App\Models\Test;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCatalogueFiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogue_filter_panel_matches_figma_sections_and_counts(): void
    {
        $reading = $this->makeTest([
            'title' => 'Lecture complète',
            'skill' => 'reading',
            'published' => true,
        ]);
        $this->makeTest([
            'title' => 'Écoute brouillon',
            'skill' => 'listening',
            'published' => false,
        ]);
        $incomplete = $this->makeTest([
            'title' => 'Écoute incomplète',
            'skill' => 'listening',
            'published' => true,
            'pcloud_quiz_id' => 123,
        ]);
        $incomplete->bankQuestions()->create(['position' => 2, 'prompt' => 'Question indisponible', 'available' => false]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.tests', ['view' => 'catalogue']))
            ->assertOk()
            ->assertSee('Filtres')
            ->assertSee('Épreuve')
            ->assertSee('Compréhension écrite')
            ->assertSee('Compréhension orale')
            ->assertSee('Structures de la langue')
            ->assertSee('État')
            ->assertSee('Publiée')
            ->assertSee('Brouillon')
            ->assertSee('Incomplète')
            ->assertSee('Accès')
            ->assertSee('Tous les forfaits')
            ->assertSee('Certains forfaits')
            ->assertSee('Source')
            ->assertSee('pCloud')
            ->assertSee('Créée ici')
            ->assertSee('Rechercher une série par nom ou numéro')
            ->assertSee('Vues enregistrées', false)
            ->assertSee('Jamais passées')
            ->assertSee('name="bank_skill[]"', false)
            ->assertSee('name="bank_state[]"', false)
            ->assertSee('name="bank_access[]"', false)
            ->assertSee('name="bank_source[]"', false);
    }

    public function test_catalogue_filters_narrow_the_series_list(): void
    {
        $reading = $this->makeTest(['title' => 'Série lecture', 'skill' => 'reading', 'published' => true]);
        $listening = $this->makeTest(['title' => 'Série écoute', 'skill' => 'listening', 'published' => true, 'pcloud_quiz_id' => 42]);
        $draft = $this->makeTest(['title' => 'Série brouillon', 'skill' => 'listening', 'published' => false]);
        $restricted = $this->makeTest([
            'title' => 'Série restreinte',
            'skill' => 'reading',
            'published' => true,
            'restricted_to_plans' => true,
        ]);
        $incomplete = $this->makeTest(['title' => 'Série incomplète', 'skill' => 'reading', 'published' => true]);
        $incomplete->bankQuestions()->create(['position' => 2, 'prompt' => 'Question manquante', 'available' => false]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.tests', ['view' => 'catalogue', 'bank_skill' => ['listening']]))
            ->assertOk()
            ->assertViewHas('catalog', fn ($catalog) => $catalog->total() === 2
                && $catalog->getCollection()->every(fn (Test $test) => $test->skill === 'listening'));

        $this->get(route('admin.tests', ['view' => 'catalogue', 'bank_state' => ['incomplete']]))
            ->assertOk()
            ->assertViewHas('catalog', fn ($catalog) => $catalog->total() === 1 && $catalog->first()->is($incomplete));

        $this->get(route('admin.tests', ['view' => 'catalogue', 'bank_access' => ['selected']]))
            ->assertOk()
            ->assertViewHas('catalog', fn ($catalog) => $catalog->total() === 1 && $catalog->first()->is($restricted));

        $this->get(route('admin.tests', ['view' => 'catalogue', 'bank_source' => ['pcloud']]))
            ->assertOk()
            ->assertViewHas('catalog', fn ($catalog) => $catalog->total() === 1 && $catalog->first()->is($listening));

        $this->get(route('admin.tests', ['view' => 'catalogue', 'bank_view' => 'drafts']))
            ->assertOk()
            ->assertViewHas('catalog', fn ($catalog) => $catalog->total() === 1 && $catalog->first()->is($draft));

        $this->get(route('admin.tests', ['view' => 'catalogue', 'bank_skill' => ['reading']]))
            ->assertOk()
            ->assertSee('Tout effacer')
            ->assertSee('Compréhension écrite')
            ->assertSee('Retirer ce filtre');

        $this->assertTrue($reading->exists);
    }
}
