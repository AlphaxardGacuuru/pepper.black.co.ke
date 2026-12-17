<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Support tickets become a chat: each person has one conversation holding
 * their whole history. Every old ticket's description becomes its first
 * message, and a person's tickets are merged into their most recently
 * active one.
 */
return new class extends Migration
{
    /** The status a merged conversation keeps: whichever needs the most attention. */
    private const STATUS_PRIORITY = ['needs_agent', 'in_progress', 'open', 'resolved', 'closed'];

    public function up(): void
    {
        Schema::table('support_tickets', function(Blueprint $table) {
            // When the customer last opened the conversation, so replies
            // after it show as unread.
            $table->timestamp('user_read_at')
                ->nullable()
                ->after('status');
            // When someone on the support team last opened the conversation,
            // so the customer sees "Seen" under their messages.
            $table->timestamp('agent_read_at')
                ->nullable()
                ->after('user_read_at');
            // When the conversation was started or last reopened, so the
            // assistant's reply limit counts from there.
            $table->timestamp('opened_at')
                ->nullable()
                ->after('agent_read_at');
        });

        DB::table('support_tickets')
            ->orderBy('created_at')
            ->get(['id', 'user_id', 'subject', 'description', 'created_at'])
            ->each(fn (object $ticket) => DB::table('support_ticket_messages')
                ->insert([
                    'id' => (string) Str::orderedUuid(),
                    'support_ticket_id' => $ticket->id,
                    'user_id' => $ticket->user_id,
                    'author' => 'user',
                    'body' => Str::of($ticket->description ?? '')
                        ->trim()
                        ->whenEmpty(fn () => str($ticket->subject))
                        ->toString(),
                    'created_at' => $ticket->created_at,
                    'updated_at' => $ticket->created_at,
                ]));

        // Before the assistant, an open ticket was waiting on a person, so
        // it stays with the team rather than going to the assistant.
        DB::table('support_tickets')
            ->where('status', 'open')
            ->update(['status' => 'needs_agent']);

        DB::table('support_tickets')
            ->orderByDesc('updated_at')
            ->get(['id', 'user_id', 'status', 'attachments'])
            ->groupBy('user_id')
            ->filter(fn (Collection $tickets) => $tickets->count() > 1)
            ->each(function(Collection $tickets) {
                $kept = $tickets->first();
                $mergedIds = $tickets->slice(1)
                    ->pluck('id');

                $attachments = $tickets->flatMap(fn (object $ticket) => json_decode($ticket->attachments ?? '[]', true) ?: [])
                    ->values();

                DB::table('support_ticket_messages')
                    ->whereIn('support_ticket_id', $mergedIds)
                    ->update(['support_ticket_id' => $kept->id]);

                DB::table('support_tickets')
                    ->where('id', $kept->id)
                    ->update([
                        'status' => collect(self::STATUS_PRIORITY)
                            ->first(fn (string $status) => $tickets->contains('status', $status), $kept->status),
                        'attachments' => $attachments->isEmpty() ? null : $attachments->toJson(),
                    ]);

                DB::table('support_tickets')
                    ->whereIn('id', $mergedIds)
                    ->delete();
            });

        // Existing conversations count as read, or every past reply would
        // show as unread the moment this ships. No agent_read_at: a read
        // receipt for a read that may never have happened would mislead.
        DB::table('support_tickets')
            ->update([
                'user_read_at' => now(),
                'opened_at' => now(),
            ]);

        Schema::table('support_tickets', function(Blueprint $table) {
            $table->unique('user_id');
        });

        // Left behind by down(); the unique index now covers the foreign key.
        if (Schema::hasIndex('support_tickets', 'support_tickets_user_id_index')) {
            Schema::table('support_tickets', function(Blueprint $table) {
                $table->dropIndex(['user_id']);
            });
        }
    }

    /** The merged tickets can't be split apart again. */
    public function down(): void
    {
        Schema::table('support_tickets', function(Blueprint $table) {
            // MySQL uses the unique index for the user_id foreign key, so it
            // needs a plain one before the unique one can go.
            $table->index('user_id');
            $table->dropUnique(['user_id']);
            $table->dropColumn(['user_read_at', 'agent_read_at', 'opened_at']);
        });

        DB::table('support_tickets')
            ->where('status', 'needs_agent')
            ->update(['status' => 'open']);
    }
};
