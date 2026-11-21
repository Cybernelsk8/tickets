<?php

use App\Livewire\Boards\Index;
use App\Models\Area;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('shows only root cards with subtasks embedded for a manager in the area scope', function () {
    $manager = User::factory()->jefeArea()->create();
    $area = Area::factory()->managedBy($manager)->create();
    $collaborator = User::factory()->colaborador()->create(['area_id' => $area->id]);

    $root = Task::factory()->create([
        'area_id' => $area->id,
        'assignee_id' => $collaborator->id,
        'title' => 'Entregable principal',
    ]);
    $doneSubtask = Task::factory()->childOf($root)->done()->create([
        'assignee_id' => $collaborator->id,
        'title' => 'Diagnosticar credenciales',
    ]);
    $pendingSubtask = Task::factory()->childOf($root)->create([
        'assignee_id' => $collaborator->id,
        'title' => 'Aplicar corrección',
    ]);

    Livewire::actingAs($manager)->test(Index::class)
        ->assertSeeHtml('wire:key="board-task-'.$root->id.'"')
        ->assertDontSeeHtml('wire:key="board-task-'.$doneSubtask->id.'"')
        ->assertDontSeeHtml('wire:key="board-task-'.$pendingSubtask->id.'"')
        ->call('toggleCard', $root->id)
        ->assertSee('Subtareas 1/2')
        ->assertSeeHtml('border-yellow-200/80')
        ->assertSee($doneSubtask->title)
        ->assertSee($pendingSubtask->title)
        ->assertSeeHtml('wire:key="board-subtask-'.$doneSubtask->id.'"');
});

it('shows assigned subtasks as individual cards with parent context for a collaborator', function () {
    $area = Area::factory()->create(['manager_id' => null]);
    $manager = User::factory()->jefeArea()->create();
    $collaborator = User::factory()->colaborador()->create(['area_id' => $area->id]);
    $ticket = Ticket::factory()->create([
        'area_id' => $area->id,
        'code' => 'TKT-9090',
    ]);
    $root = Task::factory()->create([
        'ticket_id' => $ticket->id,
        'area_id' => $area->id,
        'assignee_id' => $manager->id,
        'title' => 'Resolver acceso',
    ]);
    $subtask = Task::factory()->childOf($root)->create([
        'assignee_id' => $collaborator->id,
        'title' => 'Diagnosticar credenciales',
    ]);

    Livewire::actingAs($collaborator)->test(Index::class)
        ->assertSeeHtml('wire:key="board-task-'.$subtask->id.'"')
        ->assertDontSeeHtml('wire:key="board-task-'.$root->id.'"')
        ->assertSee('TKT-9090')
        ->assertSee('Subtarea de: Resolver acceso')
        ->call('openDetails', $root->id)
        ->assertSee('Resolver acceso');
});

it('keeps roots visible when a manager filters by the subtask assignee', function () {
    $manager = User::factory()->jefeArea()->create();
    $area = Area::factory()->managedBy($manager)->create();
    $collaborator = User::factory()->colaborador()->create(['area_id' => $area->id]);

    $root = Task::factory()->create([
        'area_id' => $area->id,
        'assignee_id' => $manager->id,
    ]);
    $subtask = Task::factory()->childOf($root)->create([
        'assignee_id' => $collaborator->id,
    ]);

    Livewire::actingAs($manager)->test(Index::class)
        ->set('filterAssigneeId', $collaborator->id)
        ->assertSeeHtml('wire:key="board-task-'.$root->id.'"')
        ->assertDontSeeHtml('wire:key="board-task-'.$subtask->id.'"');
});
