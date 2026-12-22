import { QueryClient } from "@tanstack/react-query"
import { createAsyncStoragePersister } from "@tanstack/query-async-storage-persister"
import {
	removeOldestQuery,
	type PersistQueryClientProviderProps,
} from "@tanstack/react-query-persist-client"

const ONE_WEEK = 1000 * 60 * 60 * 24 * 7

/** Bump when the shape of a persisted response changes. */
const CACHE_VERSION = "v4"

/**
 * Every page's data is saved to localStorage, so revisiting a page (even
 * after closing the app) renders the last data instantly and refetches it in
 * the background. Left out: auth, which keeps its own copy, and platform
 * settings and integrations, which can hold API keys.
 */
const UNPERSISTED_QUERY_ROOTS = new Set(["auth", "settings", "integrations"])

export const queryClient = new QueryClient({
	defaultOptions: {
		queries: {
			// Restored data must outlive the default 5 minute garbage collection,
			// or it is dropped before a page can show it.
			gcTime: ONE_WEEK,
		},
	},
})

export const queryPersister = createAsyncStoragePersister({
	storage: typeof window === "undefined" ? undefined : window.localStorage,
	key: "queryCache",
	// When localStorage is full, drop the least recently used page and retry.
	retry: removeOldestQuery,
})

export const persistOptions: PersistQueryClientProviderProps["persistOptions"] =
	{
		persister: queryPersister,
		maxAge: ONE_WEEK,
		buster: CACHE_VERSION,
		dehydrateOptions: {
			shouldDehydrateQuery: (query) =>
				query.state.status === "success" &&
				!UNPERSISTED_QUERY_ROOTS.has(String(query.queryKey[0])),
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
