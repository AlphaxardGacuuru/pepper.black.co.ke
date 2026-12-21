import { redirect } from "@tanstack/react-router"
import { queryOptions } from "@tanstack/react-query"
import { isAxiosError } from "axios"
import { clearCachedQueries, queryClient } from "@/lib/query-client"
import Axios from "@/lib/axios"
import { homePortalHref } from "@/lib/portal-context"
import type { User } from "@/types"

// After the phone has sat idle its first request often stalls instead of
// failing. The route guards wait on this request before any page renders, so
// without a limit the screen stays blank until it gives up.
const AUTH_TIMEOUT_MS = 8000

export const isUnauthenticated = (error: unknown): boolean =>
	isAxiosError(error) && error.response?.status === 401

const isTimeout = (error: unknown): boolean =>
	isAxiosError(error) &&
	(error.code === "ECONNABORTED" || error.code === "ETIMEDOUT")

/** Retry network blips, but not a 401: a stale token stays stale, and the
 *  default backoff would hold up guest pages for ~7s before redirecting. Nor
 *  a timeout: each try already waited AUTH_TIMEOUT_MS. */
export const retryUnlessUnauthenticated = (
	failureCount: number,
	error: unknown
): boolean => !isUnauthenticated(error) && !isTimeout(error) && failureCount < 3

export const AUTH_QUERY = queryOptions({
	queryKey: ["auth"] as const,
	queryFn: (): Promise<User> =>
		Axios.get("api/auth", { timeout: AUTH_TIMEOUT_MS }).then(
			(res) => res.data.data
		),
	retry: retryUnlessUnauthenticated,
})

/** The user AppContext saved on the last visit, if this browser still holds a token. */
function storedAuth(): User | null {
	try {
		const raw = localStorage.getItem("auth")

		return raw && localStorage.getItem("sanctumToken")
			? (JSON.parse(raw) as User)
			: null
	} catch {
		return null
	}
}

export async function getAuth(): Promise<User | null> {
	if (!localStorage.getItem("sanctumToken")) {
		return null
	}

	const cached = queryClient.getQueryData<User>(AUTH_QUERY.queryKey)

	if (cached !== undefined) {
		return cached
	}

	// Render straight away as the user saved on the last visit instead of
	// waiting on the network. It's marked stale, so AppContext's auth query
	// refreshes it in the background (and signs out on a 401).
	const stored = storedAuth()

	if (stored) {
		queryClient.setQueryData(AUTH_QUERY.queryKey, stored, { updatedAt: 0 })

		return stored
	}

	// The check already failed this visit without the server answering (it
	// timed out, or the phone is offline). Don't hold the next page up waiting
	// on it again; AppContext's auth query keeps retrying in the background.
	const state = queryClient.getQueryState(AUTH_QUERY.queryKey)

	if (state?.status === "error" && !isUnauthenticated(state.error)) {
		return null
	}

	try {
		return await queryClient.fetchQuery(AUTH_QUERY)
	} catch (error) {
		// Drop the stale token so later guards skip the request entirely.
		if (isUnauthenticated(error)) {
			localStorage.removeItem("sanctumToken")
		}

		return null
	}
}

/** Redirect unauthenticated users to /login. Use on protected routes. */
export async function requireAuth() {
	const auth = await getAuth()
	if (!auth) {
		throw redirect({ to: "/login" })
	}
}

/** Redirect authenticated users away from guest-only routes (e.g. login, register). */
export async function requireGuest() {
	const auth = await getAuth()
	if (auth) {
		throw redirect({ to: homePortalHref() })
	}
}

/** The signed-in user's home page (call after storing a new token). */
export async function getHomeHref(): Promise<string> {
	await getAuth()

	return homePortalHref()
}

type SuperAdminRoleEntry = {
	name?: unknown
	roleNames?: unknown
	kitchenId?: unknown
}

type SuperAdminAuthShape = {
	name?: unknown
	roleNames?: unknown
}

type RouteLocation = {
	pathname: string
}

type SuperAdminEmailShape = {
	email?: unknown
}

/** Mirrors config('admin.email') (ADMIN_EMAIL, same default) so the platform
 *  owner's account counts as a super admin even without the role, like
 *  User::isSuperAdmin() on the backend. */
const ADMIN_EMAIL =
	(import.meta.env.VITE_ADMIN_EMAIL as string | undefined) ??
	"al@pepper.black.co.ke"

/** Role "Super Admin" (global or per kitchen) or the admin email. */
/** Owns a kitchen or works in one, so the admin portal is theirs too. */
export function managesAKitchen(
	auth: Record<string, unknown> | null | undefined
): boolean {
	return [auth?.kitchenIds, auth?.assignedKitchenIds].some(
		(ids) => Array.isArray(ids) && ids.length > 0
	)
}

export function isSuperAdmin(
	auth: (SuperAdminAuthShape & SuperAdminEmailShape) | null | undefined
): boolean {
	if (!auth) {
		return false
	}

	if (
		typeof auth.email === "string" &&
		auth.email.toLowerCase() === ADMIN_EMAIL.toLowerCase()
	) {
		return true
	}

	if (!Array.isArray(auth.roleNames)) {
		return false
	}

	return auth.roleNames.some((role) => {
		if (typeof role === "string") {
			return role === "Super Admin"
		}

		if (role && typeof role === "object") {
			const typedRole = role as SuperAdminRoleEntry

			if (typedRole.name === "Super Admin") {
				return true
			}

			// Only the account's own roles count, never a role on a kitchen.
			if (
				typedRole.kitchenId === undefined &&
				Array.isArray(typedRole.roleNames)
			) {
				return typedRole.roleNames.includes("Super Admin")
			}
		}

		return false
	})
}

/** Restrict /super/ routes to super admins. */
export async function requireSuperAdmin({
	location,
}: {
	location: RouteLocation
}) {
	if (!location.pathname.includes("/super/")) {
		return
	}

	const auth = (await getAuth()) as (User & SuperAdminAuthShape) | null

	if (!auth || !isSuperAdmin(auth)) {
		throw redirect({ to: "/admin/dashboard" })
	}
}

/** Clear the auth cache — call this after logout. */
export function clearAuth() {
	localStorage.removeItem("sanctumToken")
	localStorage.removeItem("auth")
	queryClient.cancelQueries({ queryKey: AUTH_QUERY.queryKey })
	clearCachedQueries()
}

/** Bust the auth cache — call this after storing a new token so the next render fetches fresh user data. */
export function invalidateAuth() {
	// A new sign-in may be a different account: drop the previous one's data,
	// and don't start it as the saved user.
	localStorage.removeItem("auth")
	clearCachedQueries()
	queryClient.setQueryData(AUTH_QUERY.queryKey, undefined)
	queryClient.invalidateQueries({ queryKey: AUTH_QUERY.queryKey })
}
