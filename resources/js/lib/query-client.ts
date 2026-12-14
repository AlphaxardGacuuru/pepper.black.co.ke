import { QueryClient } from "@tanstack/react-query"
import { createAsyncStoragePersister } from "@tanstack/query-async-storage-persister"
import type { PersistQueryClientProviderProps } from "@tanstack/react-query-persist-client"

const ONE_DAY = 1000 * 60 * 60 * 24

/** Bump when the shape of a persisted response changes. */
const CACHE_VERSION = "v1"

/**
 * Query roots saved to localStorage so their pages render the last data
 * instantly on load, then refetch in the background. Auth, notifications
 * and the super admin portal stay in memory only.
 */
const PERSISTED_QUERY_ROOTS = new Set([
	"dashboard",
	"kitchens",
	"menu-items",
	"orders",
	"staff",
])

export const queryClient = new QueryClient({
	defaultOptions: {
		queries: {
			// Restored data must outlive the default 5 minute garbage collection,
			// or it is dropped before a page can show it.
			gcTime: ONE_DAY,
		},
	},
})

export const queryPersister = createAsyncStoragePersister({
	storage: typeof window === "undefined" ? undefined : window.localStorage,
	key: "queryCache",
})

export const persistOptions: PersistQueryClientProviderProps["persistOptions"] =
	{
		persister: queryPersister,
		maxAge: ONE_DAY,
		buster: CACHE_VERSION,
		dehydrateOptions: {
			shouldDehydrateQuery: (query) =>
				query.state.status === "success" &&
				PERSISTED_QUERY_ROOTS.has(String(query.queryKey[0])),
		},
	}

/**
 * Forget every cached response, in memory and in localStorage. Called on
 * logout and on every sign-in, so one account's data never shows for another.
 *
 * Reset rather than clear(): clear() drops queries that mounted useQuery
 * hooks (e.g. AppContext's ["auth"]) stay subscribed to, so they never see
 * the next account's data until a full reload.
 */
export function clearCachedQueries(): void {
	void queryClient.resetQueries()
	void queryPersister.removeClient()
}
