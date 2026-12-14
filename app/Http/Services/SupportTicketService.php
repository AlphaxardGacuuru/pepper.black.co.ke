<?php

namespace App\Http\Services;

use App\Enums\SupportTicketCategory;
use App\Enums\SupportTicketPriority;
use App\Enums\SupportTicketStatus;
use App\Models\Kitchen;
use App\Models\SupportTicket;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SupportTicketService extends Service
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = SupportTicket::with(['user', 'kitchen']);

        $query = $this->search($query, $request);

        $supportTickets = $query
            ->orderBy('created_at', 'DESC')
            ->paginate(min(max($request->integer('perPage', 20), 1), 100))
            ->withQueryString();

        return [
            true,
            $supportTickets->total() . " Support Tickets Retrieved",
            $supportTickets,
            SupportTicketCategory::values(),
            SupportTicketPriority::values(),
            SupportTicketStatus::values(),
        ];
    }

    public function show($id)
    {
        $supportTicket = SupportTicket::with(['user', 'kitchen'])
            ->accessibleBy(auth("sanctum")->user())
            ->findOrFail($id);

        return [
            true,
            "Support Ticket Retrieved Successfully",
            $supportTicket,
            SupportTicketCategory::values(),
            SupportTicketStatus::values(),
            SupportTicketPriority::values(),
        ];
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // A ticket can be about one of the user's own kitchens.
        $kitchenId = $request->filled('kitchenId')
            ? Kitchen::query()
                ->accessibleBy($request->user())
                ->findOrFail($request->input('kitchenId'))
                ->id
            : null;

        $supportTicket = new SupportTicket;
        $supportTicket->user_id = $request->user()->id;
        $supportTicket->kitchen_id = $kitchenId;
        $supportTicket->category = $request->input('category');
        $supportTicket->subject = $request->input('subject');
        $supportTicket->priority = $request->input('priority');
        $supportTicket->description = $request->input('description');
        $supportTicket->status = SupportTicketStatus::OPEN->value;

        // Move the user's own temporary uploads to the final support ticket
        // folder; ids that aren't theirs are skipped.
        $paths = app(TemporaryUploadService::class)->claim(
            $request->input('temporaryUploadIds', []),
            auth("sanctum")->user(),
            'support-tickets/attachments'
        );

        if ($paths !== []) {
            $supportTicket->attachments = $paths;
        }

        $saved = $supportTicket->save();

        return [$saved, "Support Ticket Submitted Successfully", $supportTicket];
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $supportTicket = SupportTicket::query()->accessibleBy($request->user())->findOrFail($id);

        // Whoever raised the ticket may edit its details; only Black (the
        // Super Admin) moves it through its statuses.
        if ($request->filled('status')
            && $request->input('status') !== $supportTicket->status
            && ! $request->user()->isSuperAdmin()) {
            throw new AuthorizationException('Only Black support can change a ticket\'s status.');
        }

        if ($request->filled('category')) {
            $supportTicket->category = $request->input('category');
        }

        if ($request->filled('subject')) {
            $supportTicket->subject = $request->input('subject');
        }

        if ($request->has('priority')) {
            $supportTicket->priority = $request->input('priority');
        }

        if ($request->has('description')) {
            $supportTicket->description = $request->input('description');
        }

        if ($request->filled('status')) {
            $supportTicket->status = $request->input('status');
        }

        $saved = $supportTicket->save();

        return [$saved, "Support Ticket Updated Successfully", $supportTicket];
    }

    public function destroy($id)
    {
        $supportTicket = SupportTicket::query()->accessibleBy(auth("sanctum")->user())->findOrFail($id);

        $deleted = DB::transaction(function() use ($supportTicket) {
            // Delete attachments from storage
            if ($supportTicket->attachments) {
                foreach ($supportTicket->attachments as $attachment) {
                    Storage::disk('public')->delete($attachment);
                }
            }

            return $supportTicket->delete();
        });

        return [$deleted, "Support Tickets Deleted Successfully", $supportTicket];
    }

    /**
     * Search / filter parameters. Only the user's own tickets are listed
     * (every ticket for the Super Admin in the super portal).
     */
    public function search($query, $request)
    {
        $query->accessibleBy($request->user());

        if ($request->filled('kitchenId') && $request->input('kitchenId') !== 'All') {
            $query->where('kitchen_id', $request->input('kitchenId'));
        }

        if ($request->filled('number')) {
            $query->where('number', 'LIKE', "%{$request->number}%");
        }

        if ($request->filled('subject')) {
            $query->where('subject', 'LIKE', "%{$request->subject}%");
        }

        if ($request->filled('category')) {
            $query->where('category', 'LIKE', "%{$request->category}%");
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return $query;
    }
}
