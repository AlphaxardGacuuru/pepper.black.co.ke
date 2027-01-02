/// <reference lib="webworker" />
import { cleanupOutdatedCaches, precacheAndRoute } from "workbox-precaching"
import { registerRoute } from "workbox-routing"
import {
	CacheFirst,
	NetworkFirst,
	StaleWhileRevalidate,
} from "workbox-strategies"
import { CacheableResponsePlugin } from "workbox-cacheable-response"
import { ExpirationPlugin } from "workbox-expiration"
import { BackgroundSyncPlugin } from "workbox-background-sync"

declare const self: ServiceWorkerGlobalScope

// ─── Precache Vite build assets ───────────────────────────────────────────────
// The build manifest is injected here by vite-plugin-pwa at build time.
precacheAndRoute(self.__WB_MANIFEST)
cleanupOutdatedCaches()

self.skipWaiting()
// Cached pages link the previous build's assets, which this version's
// precache no longer holds, so they're dropped on activation.
self.addEventListener("activate", (event) => {
	event.waitUntil(
		Promise.all([caches.delete("navigation"), caches.delete("api-stale")]).then(
			() => self.clients.claim()
		)
	)
})

self.addEventListener("message", (event) => {
	if (event.data?.type === "SKIP_WAITING") {
		self.skipWaiting()
	}
})

// ─── Caching strategies ───────────────────────────────────────────────────────

// Static assets from the Vite build: cache-first, valid for 30 days.
registerRoute(
	({ url }) =>
		url.origin === self.location.origin && url.pathname.startsWith("/build/"),
	new CacheFirst({
		cacheName: "build-assets",
		plugins: [
			new ExpirationPlugin({
				maxEntries: 120,
				maxAgeSeconds: 30 * 24 * 60 * 60,
			}),
		],
	})
)

// Favicons and PWA icons: cache-first, valid for 30 days.
registerRoute(
	({ url }) =>
		url.origin === self.location.origin &&
		/\.(png|ico|svg|webmanifest)$/.test(url.pathname),
	new CacheFirst({
		cacheName: "static-icons",
		plugins: [
			new ExpirationPlugin({
				maxEntries: 20,
				maxAgeSeconds: 30 * 24 * 60 * 60,
			}),
		],
	})
)

// Notifications change the moment they're read or deleted, so a refetch
// must reach the network (falling back to the cache only when offline);
// stale-while-revalidate would hand back the list from before the change.
registerRoute(
	({ url }) =>
		url.origin === self.location.origin &&
		url.pathname.startsWith("/api/notifications"),
	new NetworkFirst({ cacheName: "api-notifications" })
)

// Dashboard & store read API routes. The page already shows React Query's
// saved copy while it refetches, so the refetch must reach the network:
// stale-while-revalidate here would hand it back the same old response. The
// cached one is only a fallback for when the phone is offline.
const OFFLINE_FALLBACK_APIS = [
	"/api/dashboard",
	"/api/stores",
	"/api/menu-items",
	"/api/staff",
]

registerRoute(
	({ url }) =>
		url.origin === self.location.origin &&
		OFFLINE_FALLBACK_APIS.some((prefix) => url.pathname.startsWith(prefix)),
	new NetworkFirst({
		cacheName: "api-offline",
		plugins: [
			new ExpirationPlugin({
				maxEntries: 60,
				maxAgeSeconds: 24 * 60 * 60,
			}),
		],
	})
)

// Auth and payment API routes: always network-first, never serve stale data.
const NETWORK_ONLY_APIS = [
	"/api/auth",
	"/api/payments",
	"/api/billing",
	"/api/subscriptions",
	"/api/broadcasting",
]

registerRoute(
	({ url }) =>
		url.origin === self.location.origin &&
		NETWORK_ONLY_APIS.some((prefix) => url.pathname.startsWith(prefix)),
	new NetworkFirst({ cacheName: "api-auth" })
)

// ─── Background sync for mutation requests ────────────────────────────────────
// Queues PUT/DELETE/POST requests that fail due to lost connectivity and
// replays them automatically once the connection is restored.
const bgSyncPlugin = new BackgroundSyncPlugin("mutation-queue", {
	maxRetentionTime: 24 * 60, // Retry for up to 24 hours
})

registerRoute(
	({ url, request }) =>
		url.origin === self.location.origin &&
		url.pathname.startsWith("/api/") &&
		["PUT", "DELETE", "POST", "PATCH"].includes(request.method),
	new NetworkFirst({
		cacheName: "mutations",
		plugins: [bgSyncPlugin],
	}),
	"PUT"
)

registerRoute(
	({ url, request }) =>
		url.origin === self.location.origin &&
		url.pathname.startsWith("/api/") &&
		["PUT", "DELETE", "POST", "PATCH"].includes(request.method),
	new NetworkFirst({
		cacheName: "mutations",
		plugins: [bgSyncPlugin],
	}),
	"DELETE"
)

registerRoute(
	({ url, request }) =>
		url.origin === self.location.origin &&
		url.pathname.startsWith("/api/") &&
		["PUT", "DELETE", "POST", "PATCH"].includes(request.method),
	new NetworkFirst({
		cacheName: "mutations",
		plugins: [bgSyncPlugin],
	}),
	"POST"
)

registerRoute(
	({ url, request }) =>
		url.origin === self.location.origin &&
		url.pathname.startsWith("/api/") &&
		["PUT", "DELETE", "POST", "PATCH"].includes(request.method),
	new NetworkFirst({
		cacheName: "mutations",
		plugins: [bgSyncPlugin],
	}),
	"PATCH"
)

// ─── SPA navigation fallback ──────────────────────────────────────────────────
// Every page is the app shell, routed on the client by TanStack Router, so any
// cached page can stand in for another. After the phone has been idle the first
// request often stalls instead of failing, so the cached shell is served straight
// away and refreshed in the background for the next visit. Only a first visit
// waits on the network. Kept for a month so the app still opens while offline.
const NAVIGATION_CACHE = "navigation"

// Pages Laravel answers itself (Google sign-in's hop to Google and back,
// redirects, unsubscribe links, Telescope and Pulse). The app shell has no
// route for them, so serving it here shows the 404 page instead.
const SERVER_PAGES = [
	/^\/login\/[^/]+\/(redirect|callback)$/,
	/^\/unsubscribe\//,
	/^\/(telescope|pulse)(\/|$)/,
	/^\/admin\/?$/,
	/^\/(customer\/)?stores\/?$/,
	/^\/stores\/[^/]+\/?$/,
	/^\/orders\/[^/]+\/?$/,
]

registerRoute(
	({ request, url }) =>
		request.mode === "navigate" &&
		!SERVER_PAGES.some((page) => page.test(url.pathname)),
	new StaleWhileRevalidate({
		cacheName: NAVIGATION_CACHE,
		plugins: [
			new CacheableResponsePlugin({ statuses: [200] }),
			new ExpirationPlugin({
				maxEntries: 10,
				maxAgeSeconds: 30 * 24 * 60 * 60,
			}),
			{
				// A page not visited before (e.g. opened from a notification) uses
				// the shell saved for any other page.
				cachedResponseWillBeUsed: async ({ cachedResponse }) => {
					if (cachedResponse) {
						return cachedResponse
					}

					const cache = await caches.open(NAVIGATION_CACHE)
					const [key] = await cache.keys()

					return (key && (await cache.match(key))) || null
				},
			},
		],
	})
)

// ─── Web push notifications ───────────────────────────────────────────────────

type PushAction = { action: string; title: string }

// What each button does, keyed by its action name (see
// App\Notifications\Messages\WebPushMessage): post to a signed link in
// the background, or open url if that fails.
type PushActionLink = { post: string; url?: string }

// A notification a background button shows when it's done, e.g. "Turn off"
// saying the notification is now off and where to turn it back on.
type PushActionConfirmation = { title: string; body: string; url: string }

type PushNotificationData = {
	url?: string
	actions?: Record<string, PushActionLink>
}

type PushPayload = {
	title?: string
	body?: string
	icon?: string
	badge?: string
	tag?: string
	renotify?: boolean
	actions?: PushAction[]
	data?: PushNotificationData
}

// Every push must show a notification: Safari cancels the subscription of a
// site whose pushes show nothing, and Chrome shows its own "updated in the
// background" message instead. So a push with no data, or data that isn't
// JSON, still shows something.
function readPayload(data: PushMessageData | null): PushPayload {
	if (!data) {
		return {}
	}

	try {
		return data.json() as PushPayload
	} catch {
		return { body: data.text() }
	}
}

self.addEventListener("push", (event) => {
	const payload = readPayload(event.data)

	// `renotify` and `actions` (the notification's buttons) are real,
	// supported NotificationOptions fields missing from TypeScript's bundled
	// DOM lib.
	const options: NotificationOptions & {
		renotify?: boolean
		actions?: PushAction[]
	} = {
		body: payload.body,
		icon: payload.icon ?? "/notification-badge-192x192.png",
		badge: payload.badge ?? "/notification-badge-192x192.png",
		tag: payload.tag,
		renotify: payload.renotify,
		actions: payload.actions,
		data: payload.data,
	}

	event.waitUntil(
		self.registration.showNotification(
			payload.title ?? "New notification",
			options
		)
	)
})

// Opens the notification's target URL, or focuses it if already open in
// some tab, so a click never opens a duplicate window for the same page.
function openNotificationTarget(url: string) {
	return self.clients
		.matchAll({ type: "window", includeUncontrolled: true })
		.then((clients) => {
			const targetPath = new URL(url, self.location.origin).pathname
			const existing = clients.find(
				(client) => new URL(client.url).pathname === targetPath
			)

			if (existing) {
				return existing.focus()
			}

			return self.clients.openWindow(new URL(url, self.location.origin).href)
		})
}

// Posts a button's signed link. The signature stands in for the user's
// token, which the service worker can't read from the tab's localStorage.
// If it fails (the link expired or the phone is offline) the fallback page
// opens instead, so the user can do it in the app.
function runSignedAction(post: string, fallbackUrl?: string) {
	return fetch(new URL(post, self.location.origin), {
		method: "POST",
		headers: { Accept: "application/json" },
	})
		.then((response) => {
			if (!response.ok) {
				throw new Error(`Push action failed with ${response.status}`)
			}

			return response.json() as Promise<{ confirmation?: PushActionConfirmation }>
		})
		.then(({ confirmation }) => {
			if (!confirmation) {
				return
			}

			return self.registration.showNotification(confirmation.title, {
				body: confirmation.body,
				icon: "/notification-badge-192x192.png",
				badge: "/notification-badge-192x192.png",
				data: { url: confirmation.url },
			})
		})
		.catch(() => (fallbackUrl ? openNotificationTarget(fallbackUrl) : undefined))
}

self.addEventListener("notificationclick", (event) => {
	event.notification.close()

	const data = event.notification.data as PushNotificationData | undefined
	// event.action is empty for a click on the notification itself.
	const link = event.action ? data?.actions?.[event.action] : undefined

	if (link) {
		event.waitUntil(runSignedAction(link.post, link.url ?? data?.url))

		return
	}

	if (!data?.url) {
		return
	}

	event.waitUntil(openNotificationTarget(data.url))
})
