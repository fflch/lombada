<?php

namespace Tests\Feature;

use App\Models\Classification;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassificationStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_rejects_duplicate_classification_in_same_sector(): void
    {
        Classification::factory()->create(['classificacao' => 'CDU 500', 'setor' => 'STL']);

        $this->expectException(QueryException::class);

        Classification::factory()->create(['classificacao' => 'CDU 500', 'setor' => 'STL']);
    }

    public function test_same_classification_is_allowed_in_another_sector(): void
    {
        Classification::factory()->create(['classificacao' => 'CDU 500', 'setor' => 'STL']);
        Classification::factory()->create(['classificacao' => 'CDU 500', 'setor' => 'SAU']);

        $this->assertDatabaseCount('tbclassificacao', 2);
    }

    public function test_duplicate_codes_in_the_same_request_are_inserted_once(): void
    {
        $user = User::factory()->create(['setor' => 'STL']);

        $this->actingAs($user)
            ->post('/classifications', [
                'codigos' => "CDU 821.134.3\nCDU 821.134.3\nB869p",
            ])
            ->assertRedirect('/classifications/create');

        $this->assertDatabaseCount('tbclassificacao', 2);
        $this->assertDatabaseHas('tbclassificacao', [
            'classificacao' => 'CDU 821.134.3',
            'setor' => 'STL',
        ]);
        $this->assertDatabaseHas('tbclassificacao', [
            'classificacao' => 'B869p',
            'setor' => 'STL',
        ]);
    }

    public function test_existing_code_is_not_inserted_again(): void
    {
        $user = User::factory()->create(['setor' => 'STL']);
        Classification::factory()->create([
            'classificacao' => 'CDU 821.134.3',
            'setor' => 'STL',
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->post('/classifications', [
                'codigos' => "CDU 821.134.3\nNovoCodigo",
            ])
            ->assertSessionHas('success', '1 código(s) salvo(s) com sucesso! 1 código(s) já existiam e foram ignorados.');

        $this->assertDatabaseCount('tbclassificacao', 2);
    }

    public function test_same_code_can_exist_in_another_sector(): void
    {
        $user = User::factory()->create(['setor' => 'STL']);
        Classification::factory()->create([
            'classificacao' => 'CDU 821.134.3',
            'setor' => 'SAU',
        ]);

        $this->actingAs($user)
            ->post('/classifications', [
                'codigos' => 'CDU 821.134.3',
            ])
            ->assertSessionHas('success', '1 código(s) salvo(s) com sucesso!');

        $this->assertDatabaseHas('tbclassificacao', [
            'classificacao' => 'CDU 821.134.3',
            'setor' => 'STL',
        ]);
    }
}
