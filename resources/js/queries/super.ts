import { isAxiosError } from "axios"
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import type { SupportTicket, SupportTicketStatus } from "@/queries/support"
import type { UserSettings } from "@/types/auth"

/** Laravel paginator meta (resource collections and the hand-built ones). */
export type PageMeta = {
	current_page: number
	last_page: number
	total: number
	per_page?: number
}

type Paginated<T> = { data: T[]; meta: PageMeta }

/** The message from a 422 `{message}` / validation body, else a fallback. */
export function errorMessage(error: unknown, fallback: string): string {
	if (isAxiosError<{ message?: string }>(error)) {
		return error.response?.data?.message ?? fallback
	}

	if (error instanceof Error && error.message) {
		return error.message
	}

	return fallback
}

/** Throws the body's message when a 200 response says `status: false`. */
function assertStatus<T extends { status?: unknown; message?: string }>(
	body: T,
	fallback: string
): T {
	if (body.status === false) {
		throw new Error(body.message ?? fallback)
	}

	return body
}

// ─── Users & roles ───────────────────────────────────────────────────────────

type RoleNamesEntry = {
	userId?: string
	storeId?: string
	roleNames?: string[]
}

export type SuperUser = {
	id: string
	name: string
	email: string
	phone: string | null
	avatar: string | null
	accountType: string | null
	emailVerifiedAt: string | null
	roleNames: RoleNamesEntry[]
	settings: UserSettings | null
	pushSubscriptionsCount: number
	emailNotifications: string[]
	createdAt: string
}

/** The user's own (non store) roles, from UserResource.roleNames. */
export function globalRoleNames(user: SuperUser): string[] {
	const entry = user.roleNames?.find(
		(item) => item && typeof item === "object" && "userId" in item
	)

	return Array.isArray(entry?.roleNames) ? entry.roleNames : []
}

/** Platform-wide counts sent with the users list (unaffected by search). */
export type SuperUserStats = {
	total: number
	verified: number
	storeOwners: number
	newThisMonth: number
}

export function useSuperUsers(search: string, page = 1) {
	return useQuery({
		queryKey: ["super", "users", search, page],
		queryFn: () =>
			Axios.get<Paginated<SuperUser> & { stats: SuperUserStats }>("api/users", {
				params: { name: search || undefined, page },
			}).then((res) => res.data),
		placeholderData: (previous) => previous,
	})
}

export type SuperRole = { id: string; name: string }

export function useSuperRoles() {
	return useQuery({
		queryKey: ["super", "roles"],
		queryFn: () =>
			Axios.get<{ data: SuperRole[] }>("api/roles", {
				params: { idAndName: true },
			}).then((res) => res.data.data),
		staleTime: 5 * 60 * 1000,
	})
}

/** Replaces the user's roles (by name) with `roles`. */
export function useAssignRoles() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: ({ userId, roles }: { userId: string; roles: string[] }) =>
			Axios.put<{ status: unknown; message?: string }>(`api/users/${userId}`, {
				userRoles: roles,
			}).then((res) => assertStatus(res.data, "Couldn't save the roles")),
		onSettled: () => {
			queryClient.invalidateQueries({ queryKey: ["super", "users"] })
		},
	})
}

export function useDeleteUser() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (userId: string) =>
			Axios.delete<{ status: unknown; message?: string }>(
				`api/users/${userId}`
			).then((res) => assertStatus(res.data, "Couldn't delete this user")),
		// Drop the row straight away; the refetch puts it back on failure.
		onMutate: async (userId) => {
			await queryClient.cancelQueries({ queryKey: ["super", "users"] })
			queryClient.setQueriesData<Paginated<SuperUser>>(
				{ queryKey: ["super", "users"] },
				(previous) =>
					previous
						? {
								...previous,
								data: previous.data.filter((user) => user.id !== userId),
								meta: { ...previous.meta, total: previous.meta.total - 1 },
							}
						: previous
			)
		},
		onSettled: () => {
			queryClient.invalidateQueries({ queryKey: ["super", "users"] })
		},
	})
}

// ─── Referrals ───────────────────────────────────────────────────────────────

export type SuperReferrer = {
	userId: string
	name: string
	email: string
	phone: string | null
	avatar: string | null
	referralsCount: number
	/** Referrals who have set up a store. */
	activeReferralsCount: number
}

export function useSuperReferrals(search = "", page = 1) {
	return useQuery({
		queryKey: ["super", "referrals", search, page],
		queryFn: () =>
			Axios.get<Paginated<SuperReferrer>>("api/referrals", {
				params: { name: search || undefined, page },
			}).then((res) => res.data),
		placeholderData: (previous) => previous,
	})
}

// ─── Support inbox ───────────────────────────────────────────────────────────

export type SuperSupportTicketsPage = {
	data: SupportTicket[]
	meta: PageMeta & {
		counts: Record<SupportTicketStatus, number>
	}
}

export function useSuperSupportTickets(
	status: SupportTicketStatus | null,
	page: number
) {
	return useQuery({
		queryKey: ["super", "support-tickets", status, page],
		queryFn: () =>
			Axios.get<SuperSupportTicketsPage>("api/super/support-tickets", {
				params: { status: status ?? undefined, page },
			}).then((res) => res.data),
		placeholderData: (previous) => previous,
		refetchInterval: 30_000,
	})
}

export function useSuperSupportTicket(id: string | null) {
	return useQuery({
		queryKey: ["super", "support-tickets", "show", id],
		queryFn: () =>
			Axios.get<{ data: SupportTicket }>(
				`api/super/support-tickets/${id}`
			).then((res) => res.data.data),
		enabled: Boolean(id),
		refetchInterval: 15_000,
	})
}

function useSuperSupportTicketMutation<Variables>(
	request: (variables: Variables) => Promise<SupportTicket>
) {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: request,
		onSuccess: (ticket) => {
			queryClient.setQueryData(
				["super", "support-tickets", "show", ticket.id],
				ticket
			)
			queryClient.invalidateQueries({ queryKey: ["super", "support-tickets"] })
		},
	})
}

export function useReplyToSupportTicket(id: string) {
	return useSuperSupportTicketMutation((message: string) =>
		Axios.post<{ data: SupportTicket }>(
			`api/super/support-tickets/${id}/messages`,
			{ message }
		).then((res) => res.data.data)
	)
}

export function useUpdateSupportTicketStatus(id: string) {
	return useSuperSupportTicketMutation((status: SupportTicketStatus) =>
		Axios.put<{ data: SupportTicket }>(
			`api/super/support-tickets/${id}/status`,
			{ status }
		).then((res) => res.data.data)
	)
}

type SupportDraft =
	| { status: "pending" }
	| { status: "drafted"; draft: string }
	| { status: "failed"; error: string }

/** How often, and for how long, the inbox checks for a queued draft. */
const SUPPORT_DRAFT_POLL_MS = 2000
const SUPPORT_DRAFT_GIVE_UP_MS = 120_000

/**
 * Have the AI draft the team's next reply on a ticket. The draft is
 * written in a queued job, so this polls for it until it's ready.
 */
export function useDraftSupportReply(id: string) {
	return useMutation({
		mutationFn: async () => {
			const draftId = await Axios.post<{ data: { id: string } }>(
				`api/super/support-tickets/${id}/drafts`
			).then((res) => res.data.data.id)

			const giveUpAt = Date.now() + SUPPORT_DRAFT_GIVE_UP_MS

			while (Date.now() < giveUpAt) {
				await new Promise((resolve) =>
					setTimeout(resolve, SUPPORT_DRAFT_POLL_MS)
				)

				const result = await Axios.get<{ data: SupportDraft }>(
					`api/super/support-tickets/drafts/${draftId}`
				).then((res) => res.data.data)

				if (result.status === "drafted") {
					return result.draft
				}

				if (result.status === "failed") {
					throw new Error(result.error)
				}
			}

			throw new Error("The draft is taking too long. Try again.")
		},
	})
}

// ─── AI usage ────────────────────────────────────────────────────────────────

export type AiUsageTotals = {
	requests: number
	supportReplies: number
	inputTokens: number
	outputTokens: number
	costMicros: number
}

export type AiUsageUser = AiUsageTotals & {
	userId: string
	name: string
	email: string
}

export type AiUsageReport = {
	/** The month the report covers, as "YYYY-MM". */
	month: string
	/** Whether AI agents (the support assistant) may run. */
	agentsEnabled: boolean
	users: AiUsageUser[]
	totals: AiUsageTotals
}

/** AI requests, tokens and cost per user for a month ("YYYY-MM"). */
export function useSuperAiUsage(month: string) {
	return useQuery({
		queryKey: ["super", "ai-usage", month],
		queryFn: () =>
			Axios.get<AiUsageReport>("api/super/ai-usage", {
				params: { month },
			}).then((res) => res.data),
		placeholderData: (previous) => previous,
	})
}

export function useUpdateAiAgentsEnabled() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (agentsEnabled: boolean) =>
			Axios.put("api/super/ai-usage/settings", { agentsEnabled }),
		onSuccess: () => {
			queryClient.invalidateQueries({ queryKey: ["super", "ai-usage"] })
		},
	})
}
