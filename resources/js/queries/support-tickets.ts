import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import type { Paginated } from "@/queries/kitchens"

export type SupportTicketStatus = "open" | "in_progress" | "resolved" | "closed"

export type SupportTicket = {
	id: string
	number: string
	userId: string
	userName: string | null
	userAvatar: string | null
	kitchenId: string | null
	kitchenName: string | null
	category: string
	subject: string
	priority: string | null
	description: string | null
	/** Paths on the public disk (or absolute URLs). */
	attachments: string[] | null
	status: SupportTicketStatus | string
	canDelete: boolean
	createdAt: string
}

/** The choices the server offers alongside tickets. */
export type SupportTicketOptions = {
	categories: string[]
	priorities: string[]
	statuses: string[]
}

export type SupportTicketList = Paginated<SupportTicket> & SupportTicketOptions

export type SupportTicketListParams = {
	kitchenId?: string
	number?: string
	subject?: string
	category?: string
	priority?: string
	status?: string
	page?: number
	perPage?: number
}

export type SupportTicketUpdatePayload = {
	category?: string
	subject?: string
	priority?: string | null
	description?: string | null
	status?: string
}

/** A new ticket to Black, optionally about one of the user's kitchens. */
export type SupportTicketCreatePayload = {
	kitchenId?: string
	category: string
	subject: string
	priority?: string
	description?: string
	/** Ids from api/filepond/support-tickets/attachments. */
	temporaryUploadIds?: number[]
}

/** The categories and priorities a ticket picks from (SupportTicketCategory / Priority). */
export const TICKET_CATEGORIES = [
	"orders",
	"menu",
	"account",
	"bug",
	"feature_request",
	"other",
]
export const TICKET_PRIORITIES = ["low", "medium", "high", "urgent"]

type SupportTicketSaved = {
	data: SupportTicket
	saved: boolean
	message: string
}

/** "in_progress" → "In progress". */
export function ticketLabel(value: string | null | undefined): string {
	if (!value) {
		return "-"
	}

	const words = value.replace(/[_-]/g, " ")

	return words.charAt(0).toUpperCase() + words.slice(1)
}

/** Badge colours for a ticket status. */
export function ticketStatusClass(status: string): string {
	switch (status) {
		case "open":
			return "bg-emerald-500/10 text-emerald-700 dark:text-emerald-400"
		case "in_progress":
			return "bg-amber-500/10 text-amber-700 dark:text-amber-400"
		case "resolved":
			return "bg-primary/10 text-primary"
		default:
			return "bg-red-500/10 text-red-700 dark:text-red-400"
	}
}

/** Badge colours for a ticket priority. */
export function ticketPriorityClass(priority: string | null): string {
	switch (priority) {
		case "urgent":
		case "high":
			return "bg-red-500/10 text-red-700 dark:text-red-400"
		case "medium":
			return "bg-amber-500/10 text-amber-700 dark:text-amber-400"
		default:
			return "bg-muted text-muted-foreground"
	}
}

export type TicketAttachment = { name: string; href: string; isImage: boolean }

/** Stored attachment paths as links under /storage. */
export function ticketAttachments(
	attachments: string[] | null | undefined
): TicketAttachment[] {
	return (attachments ?? []).filter(Boolean).map((path) => {
		const href = /^https?:\/\//.test(path)
			? path
			: `/storage/${path.replace(/^\/+/, "")}`
		const name = path.split("/").pop() ?? path

		return {
			name,
			href,
			isImage: /\.(png|jpe?g|gif|webp|avif|svg)$/i.test(name),
		}
	})
}

// ─── Queries ─────────────────────────────────────────────────────────────────

export function useSupportTickets(params: SupportTicketListParams) {
	return useQuery({
		queryKey: ["support-tickets", "list", params],
		queryFn: () =>
			Axios.get<SupportTicketList>("api/support-tickets", {
				params: Object.fromEntries(
					Object.entries(params).filter(([, value]) => value)
				),
			}).then((res) => res.data),
		placeholderData: (previous) => previous,
	})
}

export function useSupportTicket(id: string | undefined) {
	return useQuery({
		queryKey: ["support-tickets", "show", id],
		queryFn: () =>
			Axios.get<{ data: SupportTicket } & SupportTicketOptions>(
				`api/support-tickets/${id}`
			).then((res) => res.data),
		enabled: !!id,
	})
}

export function useCreateSupportTicket() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (payload: SupportTicketCreatePayload) =>
			Axios.post<SupportTicketSaved>("api/support-tickets", payload).then(
				(res) => res.data
			),
		onSuccess: () =>
			queryClient.invalidateQueries({ queryKey: ["support-tickets", "list"] }),
	})
}

export function useUpdateSupportTicket(id: string) {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (payload: SupportTicketUpdatePayload) =>
			Axios.put<SupportTicketSaved>(`api/support-tickets/${id}`, payload).then(
				(res) => res.data
			),
		onSuccess: () =>
			queryClient.invalidateQueries({ queryKey: ["support-tickets"] }),
	})
}

/** Delete one or more tickets (the API takes comma separated ids). */
export function useDeleteSupportTickets() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (ids: string[]) =>
			Axios.delete<{ deleted: boolean; message: string }>(
				`api/support-tickets/${ids.join(",")}`
			).then((res) => res.data),
		onSuccess: (_response, ids) => {
			ids.forEach((id) =>
				queryClient.removeQueries({ queryKey: ["support-tickets", "show", id] })
			)
			queryClient.invalidateQueries({ queryKey: ["support-tickets", "list"] })
		},
	})
}
