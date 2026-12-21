<?php

namespace Tests\Feature;

use App\Models\AssistantConversation;
use App\Models\AssistantMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAssistantChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_messages_are_persisted_in_a_conversation(): void
    {
        config(['services.gemini.api_key' => '']);

        $first = $this->postJson(route('assistant.chat'), ['message' => 'Bonjour'])
            ->assertOk()
            ->assertJsonStructure(['reply', 'conversation_id']);
        $publicId = $first->json('conversation_id');

        $this->assertDatabaseCount('assistant_conversations', 1);
        $this->assertDatabaseCount('assistant_messages', 2);
        $this->assertDatabaseHas('assistant_messages', ['role' => 'user', 'content' => 'Bonjour']);
        $this->assertDatabaseHas('assistant_messages', ['role' => 'assistant']);

        $this->postJson(route('assistant.chat'), [
            'message' => 'Quel forfait choisir ?',
            'conversation_id' => $publicId,
        ])->assertOk()->assertJsonPath('conversation_id', $publicId);

        $this->assertDatabaseCount('assistant_conversations', 1);
        $this->assertDatabaseCount('assistant_messages', 4);
    }

    public function test_admin_can_monitor_search_and_delete_chats(): void
    {
        config(['services.gemini.api_key' => '']);
        $client = User::factory()->create(['name' => 'Client Test', 'email' => 'client-chat@example.com']);

        $this->actingAs($client)->postJson(route('assistant.chat'), ['message' => 'Quel forfait choisir ?'])
            ->assertOk();

        $conversation = AssistantConversation::sole();
        $this->assertSame($client->id, $conversation->user_id);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.chats.index'))
            ->assertOk()
            ->assertSee('Discussions IA')
            ->assertSee('Client Test')
            ->assertSee('client-chat@example.com')
            ->assertSee('Quel forfait choisir ?')
            ->assertSee(route('admin.chats.show', $conversation), false);

        $this->get(route('admin.chats.index', ['q' => 'forfait']))
            ->assertOk()
            ->assertSee('Client Test');

        $this->get(route('admin.chats.index', ['q' => 'introuvable-xyz']))
            ->assertOk()
            ->assertDontSee('Client Test');

        $this->get(route('admin.chats.show', $conversation))
            ->assertOk()
            ->assertSee('Assistant IA')
            ->assertSee('Quel forfait choisir ?')
            ->assertSee('Supprimer la discussion');

        $message = $conversation->messages()->where('role', 'user')->firstOrFail();
        $this->delete(route('admin.chats.messages.destroy', [$conversation, $message]))
            ->assertRedirect(route('admin.chats.show', $conversation));
        $this->assertDatabaseMissing('assistant_messages', ['id' => $message->id]);

        $this->delete(route('admin.chats.destroy', $conversation))
            ->assertRedirect(route('admin.chats.index'));
        $this->assertDatabaseCount('assistant_conversations', 0);
        $this->assertDatabaseCount('assistant_messages', 0);
    }

    public function test_admin_navigation_is_visible_and_non_admins_cannot_access_chats(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Discussions IA')
            ->assertSee(route('admin.chats.index'), false);

        $this->actingAs(User::factory()->create())->get(route('admin.chats.index'))->assertForbidden();
        $this->post(route('logout'));
        $this->get(route('admin.chats.index'))->assertRedirect(route('admin.login'));
    }
}
