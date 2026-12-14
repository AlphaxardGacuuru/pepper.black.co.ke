import { isAxiosError } from "axios"
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query"
import Axios from "@/lib/axios"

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
	kitchenId?: string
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
	createdAt: string
}

/** The user's own (non kitchen) roles, from UserResource.roleNames. */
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
	kitchenOwners: number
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
	/** Referrals who have set up a kitchen. */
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
