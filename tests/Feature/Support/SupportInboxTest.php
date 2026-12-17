<?php

namespace Tests\Feature\Support;

use App\Ai\Agents\SupportAgent;
use App\Ai\Agents\SupportDraftAgent;
use App\Enums\SupportTicketStatus;
use App\Models\AiUsage;
use App\Models\Setting;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\SupportTicketRepliedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Ai\Prompts\AgentPrompt;
use Tests\Feature\Kitchens\CreatesKitchens;
use Tests\TestCase;

/**
 * The platform owner's support inbox in the super portal.
 */
class SupportInboxTest extends TestCase
{
    use CreatesKitchens, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    private function escalatedTicket(User $customer): SupportTicket
    {
        SupportAgent::fake([['reply' => 'What is the order number?', 'escalate' => true]]);

        $id = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/support-tickets', ['message' => 'An order shows the wrong total'])
            ->json('data.id');

        return SupportTicket::findOrFail($id);
    }

    public function test_only_the_platform_owner_can_open_the_inbox(): void
    {
        $this->actingAs($this->owner(), 'sanctum')
            ->getJson('/api/super/support-tickets')
            ->assertForbidden();
    }

    public function test_the_inbox_lists_tickets_with_counts_per_status(): void
    {
        $admin = $this->superAdmin();
        $ticket = $this->escalatedTicket(User::factory()->create(['name' => 'Otieno']));

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/super/support-tickets?status=needs_agent')
            ->assertOk()
            ->assertJsonPath('data.0.id', $ticket->id)
            ->assertJsonPath('data.0.userName', 'Otieno')
            ->assertJsonPath('data.0.latestMessage.body', 'What is the order number?')
            ->assertJsonPath('meta.counts.needs_agent', 1)
            ->assertJsonPath('meta.counts.open', 0);
    }

    public function test_a_reply_from_the_team_notifies_the_customer_and_keeps_the_ai_out(): void
    {
        $customer = $this->owner();
        $ticket = $this->escalatedTicket($customer);

        $this->actingAs($this->superAdmin(), 'sanctum')
            ->postJson("/api/super/support-tickets/{$ticket->id}/messages", ['message' => 'Fixed it just now.'])
            ->assertOk()
            ->assertJsonPath('data.status', SupportTicketStatus::IN_PROGRESS->value)
            ->assertJsonPath('data.messages.2.author', 'agent');

        Notification::assertSentTo($customer, SupportTicketRepliedNotification::class);

        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/support-tickets/{$ticket->id}/messages", ['message' => 'Thanks!'])
            ->assertJsonCount(4, 'data.messages');
    }

    public function test_the_platform_owner_can_resolve_a_ticket(): void
    {
        $ticket = $this->escalatedTicket($this->owner());

        $this->actingAs($this->superAdmin(), 'sanctum')
            ->putJson("/api/super/support-tickets/{$ticket->id}/status", ['status' => 'resolved'])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved');
    }

    public function test_the_platform_owner_can_draft_a_reply_with_ai(): void
    {
        $admin = $this->superAdmin();
        $customer = $this->owner();
        $ticket = $this->escalatedTicket($customer);
        SupportDraftAgent::fake([['reply' => 'We\'ve corrected order [number].']]);

        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/support-tickets/{$ticket->id}/messages", ['message' => 'Any news?'])
            ->assertOk();

        $id = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/super/support-tickets/{$ticket->id}/drafts")
            ->assertAccepted()
            ->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/super/support-tickets/drafts/{$id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'drafted')
            ->assertJsonPath('data.draft', 'We\'ve corrected order [number].');

        SupportDraftAgent::assertPrompted(fn (AgentPrompt $prompt) => $prompt->contains('Any news?'));
        $this->assertDatabaseHas('ai_usages', ['user_id' => $admin->id, 'feature' => AiUsage::FEATURE_SUPPORT_DRAFT]);

        // Drafting doesn't post anything in the chat.
        $this->assertSame(3, $ticket->messages()->count());
    }

    public function test_drafting_is_refused_while_ai_agents_are_off(): void
    {
        $ticket = $this->escalatedTicket($this->owner());
        Setting::query()
            ->updateOrCreate(['key' => AiUsage::SETTING_AGENTS_ENABLED], ['value' => false]);
        SupportDraftAgent::fake();

        $this->actingAs($this->superAdmin(), 'sanctum')
            ->postJson("/api/super/support-tickets/{$ticket->id}/drafts")
            ->assertUnprocessable();

        SupportDraftAgent::assertNeverPrompted();
    }

    public function test_drafts_are_for_the_platform_owner_only(): void
    {
        $ticket = $this->escalatedTicket($this->owner());

        $this->actingAs($this->owner(), 'sanctum')
            ->postJson("/api/super/support-tickets/{$ticket->id}/drafts")
            ->assertForbidden();

        $this->actingAs($this->superAdmin(), 'sanctum')
            ->getJson('/api/super/support-tickets/drafts/not-a-draft')
            ->assertNotFound();
    }
}
