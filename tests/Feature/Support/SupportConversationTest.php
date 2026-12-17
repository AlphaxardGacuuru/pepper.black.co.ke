<?php

namespace Tests\Feature\Support;

use App\Ai\Agents\SupportAgent;
use App\Enums\SupportTicketStatus;
use App\Jobs\AnswerSupportTicketJob;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use App\Notifications\AdminSupportTicketEscalatedNotification;
use App\Notifications\AdminSupportTicketMessageNotification;
use App\Services\SupportTicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use Laravel\Ai\Attributes\Timeout;
use Mockery;
use NotificationChannels\WebPush\WebPushChannel;
use ReflectionClass;
use RuntimeException;
use Tests\Feature\Kitchens\CreatesKitchens;
use Tests\TestCase;

/**
 * Each user has one help chat. The AI assistant answers, and hands it to
 * the platform owner when a person has to act.
 */
class SupportConversationTest extends TestCase
{
    use CreatesKitchens, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    private function start(User $user, string $message = 'How do I add a dish?'): TestResponse
    {
        return $this->actingAs($user, 'sanctum')
            ->postJson('/api/support-tickets', ['message' => $message]);
    }

    public function test_starting_a_conversation_gets_an_ai_reply(): void
    {
        SupportAgent::fake([['reply' => 'Open Menu and tap Add item.', 'escalate' => false]]);

        $ticketId = $this->start($this->owner())
            ->assertCreated()
            ->json('data.id');

        $ticket = SupportTicket::with('messages')
            ->findOrFail($ticketId);

        $this->assertSame(SupportTicketStatus::OPEN->value, $ticket->status);
        $this->assertSame('How do I add a dish?', $ticket->subject);
        $this->assertSame(
            [
                [SupportTicketMessage::AUTHOR_USER, 'How do I add a dish?'],
                [SupportTicketMessage::AUTHOR_ASSISTANT, 'Open Menu and tap Add item.'],
            ],
            $ticket->messages
                ->map(fn ($message) => [$message->author, $message->body])
                ->all(),
        );

        SupportAgent::assertPrompted('How do I add a dish?');
    }

    public function test_the_assistant_can_hand_the_ticket_to_a_person(): void
    {
        $admin = $this->superAdmin();
        SupportAgent::fake([['reply' => 'What is the order number?', 'escalate' => true]]);

        $ticketId = $this->start($this->owner(), 'An order shows the wrong total')
            ->json('data.id');

        $this->assertSame(SupportTicketStatus::NEEDS_AGENT->value, SupportTicket::find($ticketId)->status);
        Notification::assertSentTo(
            $admin,
            AdminSupportTicketEscalatedNotification::class,
            fn ($notification, array $channels) => $channels === ['mail', 'database', WebPushChannel::class],
        );
    }

    public function test_the_assistant_hands_over_without_a_reply_when_it_doesnt_know(): void
    {
        Log::spy();
        SupportAgent::fake([['reply' => '', 'escalate' => true]]);

        $ticket = SupportTicket::findOrFail($this->start($this->owner(), 'Can two kitchens share a menu?')->json('data.id'));

        $this->assertSame(SupportTicketStatus::NEEDS_AGENT->value, $ticket->status);
        $this->assertSame(1, $ticket->messages()->count());
        Log::shouldNotHaveReceived('warning', [Mockery::on(fn (string $message) => str_contains($message, 'empty reply')), Mockery::any()]);
    }

    public function test_customer_messages_notify_the_platform_owner_once_a_person_has_the_ticket(): void
    {
        $admin = $this->superAdmin();
        $customer = $this->owner();
        SupportAgent::fake([['reply' => 'Hi!', 'escalate' => false]]);

        $ticketId = $this->start($customer)->json('data.id');

        Notification::assertNotSentTo($admin, AdminSupportTicketMessageNotification::class);

        app(SupportTicketService::class)->escalate(SupportTicket::findOrFail($ticketId));

        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/support-tickets/{$ticketId}/messages", ['message' => 'Hello?'])
            ->assertOk();

        Notification::assertSentTo(
            $admin,
            AdminSupportTicketMessageNotification::class,
            fn ($notification, array $channels) => $channels === ['database', WebPushChannel::class],
        );
    }

    public function test_a_reply_shows_as_unread_until_the_customer_opens_the_conversation(): void
    {
        SupportAgent::fake([['reply' => 'Hi!', 'escalate' => false]]);
        $customer = $this->owner();
        $ticketId = $this->start($customer)->json('data.id');

        $this->travel(1)->minute();
        app(SupportTicketService::class)->addMessage(SupportTicket::findOrFail($ticketId), SupportTicketMessage::AUTHOR_AGENT, 'We are on it.');

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/support-tickets/pending')
            ->assertOk()
            ->assertExactJson(['data' => ['unread' => 1, 'waiting' => null]]);

        $this->travel(1)->minute();

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/support-tickets/mine')
            ->assertOk()
            ->assertJsonPath('data.id', $ticketId);

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/support-tickets/pending')
            ->assertJsonPath('data.unread', 0);
    }

    public function test_reading_a_conversation_does_not_bump_it_up_the_inbox(): void
    {
        SupportAgent::fake([['reply' => 'Hi!', 'escalate' => false]]);
        $customer = $this->owner();
        $ticketId = $this->start($customer)->json('data.id');
        $updatedAt = SupportTicket::findOrFail($ticketId)->getRawOriginal('updated_at');

        $this->travel(1)->hour();

        $this->actingAs($customer, 'sanctum')
            ->getJson("/api/support-tickets/{$ticketId}")
            ->assertOk();

        $this->assertSame($updatedAt, SupportTicket::findOrFail($ticketId)->getRawOriginal('updated_at'));
    }

    public function test_the_customer_sees_when_the_team_has_read_their_message(): void
    {
        $admin = $this->superAdmin();
        $customer = $this->owner();
        SupportAgent::fake([['reply' => 'Hi!', 'escalate' => true]]);
        $ticketId = $this->start($customer)->json('data.id');

        $this->actingAs($customer, 'sanctum')
            ->getJson("/api/support-tickets/{$ticketId}")
            ->assertJsonPath('data.agentReadAt', null);

        $this->travel(1)->hour();

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/super/support-tickets/{$ticketId}")
            ->assertOk();

        $this->actingAs($customer, 'sanctum')
            ->getJson("/api/support-tickets/{$ticketId}")
            ->assertJsonPath('data.agentReadAt', now()->toIso8601String());
    }

    public function test_the_platform_owners_badge_counts_tickets_waiting_on_a_person(): void
    {
        $admin = $this->superAdmin();
        $customer = $this->owner();
        SupportAgent::fake([
            ['reply' => 'Hi!', 'escalate' => false],
            ['reply' => 'Hi!', 'escalate' => false],
            ['reply' => 'Hi!', 'escalate' => false],
        ]);
        $service = app(SupportTicketService::class);

        // Handed over and not answered yet.
        $service->escalate(SupportTicket::findOrFail($this->start($this->owner())->json('data.id')));

        // Answered by a person, then the customer wrote again.
        $followedUp = SupportTicket::findOrFail($this->start($customer)->json('data.id'));
        $service->addMessage($followedUp, SupportTicketMessage::AUTHOR_AGENT, 'Done.');
        $this->travel(1)->minute();
        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/support-tickets/{$followedUp->id}/messages", ['message' => 'Thanks, one more thing'])
            ->assertOk();

        // Answered by a person, customer hasn't written since.
        $service->addMessage(SupportTicket::findOrFail($this->start($this->owner())->json('data.id')), SupportTicketMessage::AUTHOR_AGENT, 'Done.');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/support-tickets/pending')
            ->assertOk()
            ->assertJsonPath('data.waiting', 2);
    }

    public function test_an_ai_failure_hands_the_ticket_to_a_person_after_every_attempt(): void
    {
        Sleep::fake();
        $attempts = 0;
        SupportAgent::fake(function() use (&$attempts) {
            $attempts++;

            throw new RuntimeException('Gemini is down');
        });

        $ticket = SupportTicket::find($this->start($this->owner())->json('data.id'));

        $this->assertSame(SupportTicketService::ASSISTANT_ATTEMPTS, $attempts);
        $this->assertSame(SupportTicketStatus::NEEDS_AGENT->value, $ticket->status);
        $this->assertSame(SupportTicketMessage::AUTHOR_USER, $ticket->latestMessage->author);
    }

    public function test_a_passing_ai_failure_is_retried_instead_of_handed_over(): void
    {
        Sleep::fake();
        $attempts = 0;
        SupportAgent::fake(function() use (&$attempts) {
            if (++$attempts === 1) {
                throw new RuntimeException('503 The model is overloaded');
            }

            return ['reply' => 'Open Menu and tap Add item.', 'escalate' => false];
        });

        $ticket = SupportTicket::find($this->start($this->owner())->json('data.id'));

        $this->assertSame(SupportTicketStatus::OPEN->value, $ticket->status);
        $this->assertSame('Open Menu and tap Add item.', $ticket->latestMessage->body);
    }

    public function test_an_empty_ai_reply_is_logged_before_handing_over(): void
    {
        Log::spy();
        SupportAgent::fake([['reply' => '', 'escalate' => false]]);

        $ticketId = $this->start($this->owner())->json('data.id');

        $this->assertSame(SupportTicketStatus::NEEDS_AGENT->value, SupportTicket::find($ticketId)->status);
        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message) => str_contains($message, 'empty reply'))
            ->once();
    }

    public function test_every_ai_attempt_fits_in_the_job_timeout(): void
    {
        $agentTimeout = (new ReflectionClass(SupportAgent::class))
            ->getAttributes(Timeout::class)[0]
            ->newInstance()
            ->value;
        $pauses = collect(range(1, SupportTicketService::ASSISTANT_ATTEMPTS - 1))->sum();
        $jobTimeout = (new AnswerSupportTicketJob(new SupportTicket))->timeout;

        $this->assertLessThan($jobTimeout, SupportTicketService::ASSISTANT_ATTEMPTS * $agentTimeout + $pauses);
        $this->assertLessThan(config('queue.connections.redis.retry_after'), $jobTimeout);
    }

    public function test_the_assistant_stays_quiet_once_a_person_has_the_ticket(): void
    {
        SupportAgent::fake([['reply' => 'Hi!', 'escalate' => false]]);
        $user = $this->owner();
        $ticketId = $this->start($user)->json('data.id');

        app(SupportTicketService::class)->escalate(SupportTicket::findOrFail($ticketId));

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/support-tickets/{$ticketId}/messages", ['message' => 'Hello?'])
            ->assertOk()
            ->assertJsonPath('data.messages.2.author', SupportTicketMessage::AUTHOR_USER);

        $this->assertSame(1, SupportTicket::find($ticketId)->messages()->where('author', 'assistant')->count());
    }

    public function test_the_assistant_gets_earlier_messages_as_history_and_unanswered_ones_as_the_prompt(): void
    {
        SupportAgent::fake([['reply' => 'Open Menu and tap Add item.', 'escalate' => false]]);
        $ticket = SupportTicket::findOrFail($this->start($this->owner())->json('data.id'));

        // Two messages in a row, before the assistant replies to either.
        $ticket->messages()->create(['author' => SupportTicketMessage::AUTHOR_USER, 'body' => 'How big can photos be?']);
        $ticket->messages()->create(['author' => SupportTicketMessage::AUTHOR_USER, 'body' => 'And what formats?']);

        $agent = new SupportAgent($ticket);

        $this->assertSame(
            ['How do I add a dish?', 'Open Menu and tap Add item.'],
            collect($agent->messages())
                ->pluck('content')
                ->all(),
        );
        $this->assertSame("How big can photos be?\n\nAnd what formats?", $agent->pendingQuestion());
    }

    public function test_a_ticket_goes_to_a_person_after_the_reply_limit(): void
    {
        config(['services.support_assistant.max_replies' => 1]);
        SupportAgent::fake([['reply' => 'First answer.', 'escalate' => false]]);
        $user = $this->owner();
        $ticketId = $this->start($user)->json('data.id');

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/support-tickets/{$ticketId}/messages", ['message' => 'Still stuck'])
            ->assertJsonPath('data.status', SupportTicketStatus::NEEDS_AGENT->value)
            ->assertJsonCount(3, 'data.messages')
            ->assertJsonPath('data.messages.2.body', 'Still stuck');
    }

    public function test_writing_on_a_resolved_conversation_reopens_it_for_the_assistant(): void
    {
        SupportAgent::fake([
            ['reply' => 'Done!', 'escalate' => false],
            ['reply' => 'Welcome back.', 'escalate' => false],
        ]);
        $user = $this->owner();
        $ticketId = $this->start($user)->json('data.id');

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/support-tickets/{$ticketId}/close")
            ->assertJsonPath('data.status', SupportTicketStatus::RESOLVED->value);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/support-tickets/{$ticketId}/messages", ['message' => 'One more thing'])
            ->assertJsonPath('data.status', SupportTicketStatus::OPEN->value)
            ->assertJsonPath('data.messages.3.body', 'Welcome back.');
    }

    public function test_users_only_see_their_own_conversation(): void
    {
        SupportAgent::fake();
        $owner = $this->owner();
        $other = $this->owner();
        $ticketId = $this->start($owner)->json('data.id');

        $this->actingAs($other, 'sanctum')
            ->getJson('/api/support-tickets/mine')
            ->assertOk()
            ->assertExactJson(['data' => null]);
        $this->actingAs($other, 'sanctum')
            ->getJson("/api/support-tickets/{$ticketId}")
            ->assertNotFound();
        $this->actingAs($other, 'sanctum')
            ->postJson("/api/support-tickets/{$ticketId}/messages", ['message' => 'hi'])
            ->assertNotFound();

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/support-tickets/mine')
            ->assertOk()
            ->assertJsonPath('data.id', $ticketId);
    }

    public function test_every_message_goes_into_the_one_conversation(): void
    {
        SupportAgent::fake([
            ['reply' => 'Open Menu and tap Add item.', 'escalate' => false],
            ['reply' => 'Share your storefront link.', 'escalate' => false],
        ]);
        $user = $this->owner();
        $ticketId = $this->start($user)->json('data.id');

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/support-tickets/{$ticketId}/close")
            ->assertOk();

        $this->start($user, 'How do customers find me?')
            ->assertOk()
            ->assertJsonPath('data.id', $ticketId)
            ->assertJsonPath('data.status', SupportTicketStatus::OPEN->value)
            ->assertJsonPath('data.subject', 'How do customers find me?')
            ->assertJsonCount(4, 'data.messages')
            ->assertJsonPath('data.messages.0.body', 'How do I add a dish?')
            ->assertJsonPath('data.messages.3.body', 'Share your storefront link.');

        $this->assertSame(1, SupportTicket::where('user_id', $user->id)->count());
    }

    public function test_the_reply_limit_counts_from_when_the_conversation_was_reopened(): void
    {
        config(['services.support_assistant.max_replies' => 1]);
        SupportAgent::fake([
            ['reply' => 'First answer.', 'escalate' => false],
            ['reply' => 'Second answer.', 'escalate' => false],
        ]);
        $user = $this->owner();
        $ticketId = $this->start($user)->json('data.id');

        $this->travel(1)->minute();
        $this->actingAs($user, 'sanctum')
            ->postJson("/api/support-tickets/{$ticketId}/close");

        $this->start($user, 'A new question')
            ->assertJsonPath('data.status', SupportTicketStatus::OPEN->value)
            ->assertJsonPath('data.messages.3.body', 'Second answer.');
    }

    public function test_the_prompt_includes_the_knowledge_base_and_the_customers_kitchens(): void
    {
        SupportAgent::fake();
        $user = tap($this->owner())
            ->update(['name' => 'Wanjiku Test']);
        $this->kitchenFor($user, ['name' => 'Mama Oliech']);

        $this->start($user);

        SupportAgent::assertPrompted(function($prompt) {
            $instructions = (string) $prompt->agent->instructions();

            return str_contains($instructions, 'Name: Wanjiku Test')
                && str_contains($instructions, 'Mama Oliech')
                && str_contains($instructions, 'Black Pepper: how the app works');
        });
    }
}
