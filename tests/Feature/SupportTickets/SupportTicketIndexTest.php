<?php

namespace Tests\Feature\SupportTickets;

use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Kitchens\CreatesKitchens;
use Tests\TestCase;

/**
 * Kitchen owners and staff raise tickets to Black; the Super Admin works
 * through them.
 */
class SupportTicketIndexTest extends TestCase
{
    use CreatesKitchens, RefreshDatabase;

    private function ticketBy(User $user, array $attributes = []): SupportTicket
    {
        return SupportTicket::query()
            ->forceCreate([
                'user_id' => $user->id,
                'category' => 'orders',
                'subject' => 'Orders not showing',
                'status' => 'open',
                ...$attributes,
            ]);
    }

    public function test_an_owner_raises_a_ticket_about_their_kitchen(): void
    {
        $owner = $this->owner();
        $kitchen = $this->kitchenFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/support-tickets', [
                'kitchenId' => $kitchen->id,
                'category' => 'menu',
                'subject' => "Can't add photos",
                'priority' => 'low',
            ])
            ->assertCreated()
            ->assertJsonPath('data.kitchenName', $kitchen->name)
            ->assertJsonPath('data.userName', $owner->name)
            ->assertJsonPath('data.status', 'open');
    }

    public function test_a_ticket_cannot_name_someone_elses_kitchen(): void
    {
        $foreign = $this->kitchenFor($this->owner());

        $this->actingAs($this->owner(), 'sanctum')
            ->postJson('/api/support-tickets', [
                'kitchenId' => $foreign->id,
                'category' => 'menu',
                'subject' => 'Hello',
            ])
            ->assertNotFound();
    }

    public function test_users_only_see_their_own_tickets(): void
    {
        $owner = $this->owner();
        $mine = $this->ticketBy($owner);
        $this->ticketBy($this->owner());

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/support-tickets')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $mine->id);
    }

    public function test_someone_elses_ticket_is_not_found(): void
    {
        $ticket = $this->ticketBy($this->owner());

        $this->actingAs($this->owner(), 'sanctum')
            ->getJson("/api/support-tickets/{$ticket->id}")
            ->assertNotFound();
    }

    public function test_only_the_super_admin_changes_a_tickets_status(): void
    {
        $owner = $this->owner();
        $ticket = $this->ticketBy($owner);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/support-tickets/{$ticket->id}", ['status' => 'resolved'])
            ->assertForbidden();

        $this->actingAs($this->superAdmin(), 'sanctum')
            ->putJson("/api/support-tickets/{$ticket->id}", ['status' => 'resolved'], ['X-Portal' => 'super'])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved');
    }

    public function test_the_super_admin_sees_every_ticket_in_the_super_portal(): void
    {
        $this->ticketBy($this->owner());
        $this->ticketBy($this->owner());

        $this->actingAs($this->superAdmin(), 'sanctum')
            ->getJson('/api/support-tickets', ['X-Portal' => 'super'])
            ->assertOk()
            ->assertJsonPath('meta.total', 2);
    }

    public function test_the_raiser_deletes_their_ticket(): void
    {
        $owner = $this->owner();
        $ticket = $this->ticketBy($owner);

        $this->actingAs($owner, 'sanctum')
            ->deleteJson("/api/support-tickets/{$ticket->id}")
            ->assertOk();

        $this->assertModelMissing($ticket);
    }
}
