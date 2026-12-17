<?php

namespace App\Services;

use App\Ai\Agents\SupportAgent;
use App\Enums\SupportTicketCategory;
use App\Enums\SupportTicketStatus;
use App\Events\SupportTicketEscalatedEvent;
use App\Events\SupportTicketMessageCreatedEvent;
use App\Http\Services\TemporaryUploadService;
use App\Models\AiUsage;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SupportTicketService
{
    /**
     * Tries at the AI provider before handing the ticket to a person. With
     * SupportAgent's timeout this has to fit AnswerSupportTicketJob's.
     */
    public const ASSISTANT_ATTEMPTS = 3;

    public function __construct(
        protected AiUsageService $aiUsageService,
        protected TemporaryUploadService $temporaryUploadService,
    ) {}

    /**
     * The user's one support conversation with its whole history, or null
     * before they've written for the first time.
     */
    public function conversationFor(User $user): ?SupportTicket
    {
        return SupportTicket::with(['user', 'messages'])
            ->where('user_id', $user->id)
            ->first();
    }

    /**
     * What the support badge counts: the user's tickets with a reply they
     * haven't opened and, for the platform owner, tickets waiting on a
     * person (null for everyone else).
     *
     * @return array{unread: int, waiting: int|null}
     */
    public function pending(User $user): array
    {
        return [
            'unread' => SupportTicket::query()
                ->where('user_id', $user->id)
                ->unreadByCustomer()
                ->count(),
            'waiting' => $user->isSuperAdmin()
                ? SupportTicket::query()
                    ->waitingOnPerson()
                    ->count()
                : null,
        ];
    }

    /**
     * One of the user's own tickets, with the whole conversation. Anyone
     * else's ticket is a 404, not a 403, so ids can't be probed.
     */
    public function findForUser(User $user, string $id): SupportTicket
    {
        return SupportTicket::with(['user', 'messages'])
            ->where('user_id', $user->id)
            ->findOrFail($id);
    }

    /**
     * Add the customer's message to their conversation, starting it with
     * this message the first time they write.
     */
    public function send(Request $request, User $user): SupportTicket
    {
        $supportTicket = SupportTicket::query()
            ->where('user_id', $user->id)
            ->first();

        if (! $supportTicket) {
            try {
                return $this->store($request, $user);
            } catch (UniqueConstraintViolationException) {
                // A second first message raced this one and started the
                // conversation, so write into that instead.
                return $this->send($request, $user);
            }
        }

        if ($attachments = $this->claimAttachments($request, $user)) {
            $supportTicket->update(['attachments' => [...$supportTicket->attachments ?? [], ...$attachments]]);
        }

        $this->addMessage($supportTicket, SupportTicketMessage::AUTHOR_USER, $request->input('message'), $user);

        return $supportTicket->load(['user', 'messages']);
    }

    /**
     * Start the customer's conversation with their first message. The
     * subject comes from the message unless one was given.
     */
    private function store(Request $request, User $user): SupportTicket
    {
        $body = trim($request->input('message'));

        $supportTicket = DB::transaction(fn () => SupportTicket::create([
            'user_id' => $user->id,
            'category' => $request->input('category', SupportTicketCategory::OTHER->value),
            'subject' => $request->input('subject') ?: Str::limit(Str::squish($body), 80),
            'priority' => $request->input('priority'),
            'description' => $body,
            'status' => SupportTicketStatus::OPEN->value,
            'opened_at' => now(),
            'attachments' => $this->claimAttachments($request, $user) ?: null,
        ]));

        $this->addMessage($supportTicket, SupportTicketMessage::AUTHOR_USER, $body, $user);

        return $supportTicket->load(['user', 'messages']);
    }

    /**
     * Add a message to the conversation. A customer writing on a finished
     * conversation reopens it for the assistant, with their message as the
     * subject the support inbox shows.
     */
    public function addMessage(SupportTicket $supportTicket, string $author, string $body, ?User $user = null): SupportTicketMessage
    {
        $finished = [SupportTicketStatus::RESOLVED->value, SupportTicketStatus::CLOSED->value];

        if ($author === SupportTicketMessage::AUTHOR_USER && in_array($supportTicket->status, $finished, true)) {
            $supportTicket->update([
                'status' => SupportTicketStatus::OPEN->value,
                'subject' => Str::limit(Str::squish($body), 80),
                'opened_at' => now(),
            ]);
        }

        if ($author === SupportTicketMessage::AUTHOR_AGENT && $supportTicket->status !== SupportTicketStatus::RESOLVED->value) {
            $supportTicket->update(['status' => SupportTicketStatus::IN_PROGRESS->value]);
        }

        $message = $supportTicket->messages()
            ->create([
                'user_id' => $user?->id,
                'author' => $author,
                'body' => trim($body),
            ]);

        // Bumps the ticket up the support inbox.
        $supportTicket->touch();

        SupportTicketMessageCreatedEvent::dispatch($message);

        return $message;
    }

    /**
     * Hand the ticket to a person. Nothing is posted in the chat: the
     * customer only sees that the reply takes longer.
     */
    public function escalate(SupportTicket $supportTicket): void
    {
        if ($supportTicket->status !== SupportTicketStatus::OPEN->value) {
            return;
        }

        $supportTicket->update(['status' => SupportTicketStatus::NEEDS_AGENT->value]);

        SupportTicketEscalatedEvent::dispatch($supportTicket);
    }

    /**
     * Reply to the customer's latest message(s) with the AI assistant, or
     * hand the ticket to a person when the assistant can't help.
     */
    public function answerWithAssistant(SupportTicket $supportTicket): void
    {
        $supportTicket->refresh();

        if ($supportTicket->status !== SupportTicketStatus::OPEN->value) {
            return;
        }

        // Already answered, e.g. by the job for an earlier message that
        // ran after this one arrived.
        if ($supportTicket->latestMessage?->author !== SupportTicketMessage::AUTHOR_USER) {
            return;
        }

        // Counted since the conversation was last reopened, so a long
        // history doesn't hand every new question to a person.
        $replies = $supportTicket->messages()
            ->where('author', SupportTicketMessage::AUTHOR_ASSISTANT)
            ->when($supportTicket->opened_at, fn ($query, $openedAt) => $query->where('created_at', '>=', $openedAt))
            ->count();

        if (! AiUsage::agentsEnabled() || $replies >= config('services.support_assistant.max_replies')) {
            $this->escalate($supportTicket);

            return;
        }

        // Gemini sometimes fails a request outright (overloaded, rate
        // limited), so a failure is retried before a person takes over.
        try {
            $agent = new SupportAgent($supportTicket);
            $response = retry(
                self::ASSISTANT_ATTEMPTS,
                fn () => $agent->prompt($agent->pendingQuestion()),
                fn (int $attempt) => $attempt * 1000,
            );
        } catch (Throwable $exception) {
            Log::error("Support assistant failed on ticket {$supportTicket->id}: {$exception->getMessage()}");

            $this->escalate($supportTicket);

            return;
        }

        $this->aiUsageService->record($supportTicket->user_id, AiUsage::FEATURE_SUPPORT_REPLY, $response, $supportTicket);

        $reply = trim((string) ($response['reply'] ?? ''));
        $escalate = (bool) ($response['escalate'] ?? false);

        // The assistant hands over without a word when it has nothing to
        // ask the customer, e.g. a question it can't answer.
        if ($reply === '' && $escalate) {
            $this->escalate($supportTicket);

            return;
        }

        // A cut-off or malformed answer decodes to nothing rather than
        // throwing, so say why here, or it looks like a deliberate handoff.
        if ($reply === '') {
            Log::warning("Support assistant gave an empty reply on ticket {$supportTicket->id}.", [
                'finishReason' => $response->steps->last()?->finishReason?->value,
                'text' => Str::limit((string) $response->text, 500),
            ]);

            $this->escalate($supportTicket);

            return;
        }

        $this->addMessage($supportTicket, SupportTicketMessage::AUTHOR_ASSISTANT, $reply);

        if ($escalate) {
            $this->escalate($supportTicket);
        }
    }

    /**
     * Search / filter parameters for the support inbox.
     *
     * @param  Builder<SupportTicket>  $query
     * @return Builder<SupportTicket>
     */
    public function search(Builder $query, Request $request): Builder
    {
        return $query
            ->when($request->filled('number'), fn (Builder $query) => $query->where('number', 'LIKE', "%{$request->number}%"))
            ->when($request->filled('subject'), fn (Builder $query) => $query->where('subject', 'LIKE', "%{$request->subject}%"))
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->status));
    }

    /**
     * Move the user's own FilePond uploads into the support ticket folder;
     * ids that aren't theirs are skipped.
     *
     * @return array<int, string>
     */
    private function claimAttachments(Request $request, User $user): array
    {
        return $this->temporaryUploadService
            ->claim($request->input('temporaryUploadIds', []), $user, 'support-tickets/attachments');
    }
}
