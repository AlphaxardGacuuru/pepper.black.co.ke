import { configureEcho } from "@laravel/echo-react"
import { Workbox } from "workbox-window"
import Axios from "@/lib/axios"
import { StrictMode, createElement, useMemo } from "react"
import type { ComponentType, ReactNode } from "react"
import { createRoot } from "react-dom/client"
import {
	Outlet,
	RouterProvider,
	createRootRoute,
	createRoute,
	createRouter,
} from "@tanstack/react-router"
import { PersistQueryClientProvider } from "@tanstack/react-query-persist-client"
import { persistOptions, queryClient } from "@/lib/query-client"
import { requireAuth, requireGuest, requireSuperAdmin } from "@/middleware/auth"
import { AppPageProvider, useLayoutProps, usePage } from "@/lib/spa"
import { Toaster, FlashToastHandler } from "@/components/ui/sonner"
import { TooltipProvider } from "@/components/ui/tooltip"
import { initializeTheme } from "@/hooks/use-appearance"
import AppLayout from "@/layouts/app-layout"
import AuthLayout from "@/layouts/auth-layout"
import PublicLayout from "@/layouts/public-layout"
import SettingsLayout from "@/layouts/settings/layout"
import SuperLayout from "@/layouts/super/layout"
import { AppProvider, useApp } from "@/contexts/AppContext"
import { discoverPageRoutes } from "@/router/page-routes"
import NotFound from "@/components/not-found"
import PwaInstallModal from "@/components/pwa-install-modal"
import PermissionsOnboardingModal from "@/components/permissions-onboarding-modal"
import { MobileInstallGate } from "@/components/mobile-install-gate"
import { AdminNotificationsGate } from "@/components/admin-notifications-gate"
import toast from "@/lib/toast"

// ─── Types ───────────────────────────────────────────────────────────────────

type RegisteredPageRoute = {
	componentName: string
	path: string
}

type SpaPage = {
	component: string
	props: Record<string, unknown>
	url: string
}

// ─── Router ──────────────────────────────────────────────────────────────────

const GUEST_ONLY = new Set([
	"auth/login",
	"auth/register",
	"auth/forgot-password",
	"auth/reset-password",
	"auth/two-factor-challenge",
])

const PUBLIC = new Set(["welcome", "auth/socialite-callback", "auth/verify-email", "terms", "privacy"])

/** The terms and privacy policy, readable by anyone, logged in or not. */
const LEGAL_PAGES = new Set(["terms", "privacy"])

/** Anyone can browse a menu and follow an order; placing one asks them to sign in there. */
const PUBLIC_CUSTOMER_PAGES = new Set([
	"customer/dashboard",
	"customer/stores/[id]",
	"customer/orders/[id]",
])

function isCustomerPage(componentName: string): boolean {
	return PUBLIC_CUSTOMER_PAGES.has(componentName)
}

const pages = import.meta.glob<{
	default: ComponentType<Record<string, unknown>>
}>("./pages/**/*.tsx", { eager: true })

const discoveredRoutes: RegisteredPageRoute[] = discoverPageRoutes(
	Object.keys(pages),
	"./pages/"
)

// Gated on auth so the install/notifications prompts never show to guests —
// pulled out of RootLayout since useApp() only works inside <AppProvider>.
function OnboardingModals() {
	const { auth } = useApp()

	if (!auth) {
		return null
	}

	return (
		<>
			<PwaInstallModal />
			<PermissionsOnboardingModal />
		</>
	)
}

// Mounts once for the entire app lifetime — survives navigation
function RootLayout() {
	return (
		<PersistQueryClientProvider
			client={queryClient}
			persistOptions={persistOptions}>
			<AppProvider>
				<TooltipProvider delayDuration={0}>
					{/* The onboarding prompts sit inside the gates so they never
					open over the install or notifications screen. */}
					<MobileInstallGate>
						<AdminNotificationsGate>
							<Outlet />
							<OnboardingModals />
						</AdminNotificationsGate>
					</MobileInstallGate>
				</TooltipProvider>
				<Toaster />
			</AppProvider>
		</PersistQueryClientProvider>
	)
}

const rootRoute = createRootRoute({
	component: RootLayout,
	notFoundComponent: NotFound,
})

const tanstackRoutes = discoveredRoutes.map((discoveredRoute) => {
	let route: any = null

	const component = () => {
		if (!route) {
			throw new Error("Route instance was not initialized.")
		}

		const params = route.useParams() as Record<string, string>
		const email = new URLSearchParams(window.location.search).get("email")

		const sharedProps: Record<string, unknown> = {
			auth: { user: null },
			sidebarOpen: true,
			name: "Black Pepper",
		}

		const pageSpecificProps: Record<string, unknown> = {
			...params,
			...(discoveredRoute.componentName === "auth/reset-password"
				? { email: email ?? "" }
				: {}),
		}

		const page: SpaPage = {
			component: discoveredRoute.componentName,
			props: { ...sharedProps, ...pageSpecificProps },
			url: `${window.location.pathname}${window.location.search}`,
		}

		return (
			<AppPageProvider page={page}>
				<PageRenderer />
				<FlashToastHandler />
			</AppPageProvider>
		)
	}

	const routePath =
		discoveredRoute.componentName === "welcome"
			? "/"
			: discoveredRoute.path.replace(/^\//, "")

	route = createRoute({
		getParentRoute: () => rootRoute,
		path: routePath,
		component,
		beforeLoad: GUEST_ONLY.has(discoveredRoute.componentName)
			? requireGuest
			: PUBLIC.has(discoveredRoute.componentName) ||
				  isCustomerPage(discoveredRoute.componentName)
				? undefined
				: async (ctx) => {
						await requireAuth()
						await requireSuperAdmin(ctx)
					},
	})

	return route
})

const routeTree = rootRoute.addChildren(tanstackRoutes)

// Query strings stay plain strings (?storeId=12), matching the pages that
// read them with URLSearchParams, instead of TanStack's JSON-encoded default.
const router = createRouter({
	routeTree,
	defaultNotFoundComponent: NotFound,
	parseSearch: (searchString) =>
		Object.fromEntries(new URLSearchParams(searchString)),
	stringifySearch: (search) => {
		const query = new URLSearchParams(
			Object.entries(search)
				.filter(([, value]) => value !== undefined && value !== null)
				.map(([key, value]) => [key, String(value)])
		).toString()

		return query ? `?${query}` : ""
	},
})

declare module "@tanstack/react-router" {
	interface Register {
		router: typeof router
	}
}

// ─── Components ──────────────────────────────────────────────────────────────

function resolvePage(componentName: string) {
	const modulePath = `./pages/${componentName}.tsx`
	const resolved = pages[modulePath]

	if (!resolved) {
		throw new Error(`Unable to resolve page component: ${componentName}`)
	}

	return resolved.default
}

function applyLayout(
	componentName: string,
	element: ReactNode,
	layoutProps: Record<string, unknown>
) {
	switch (true) {
		case componentName === "welcome":
			return element
		case LEGAL_PAGES.has(componentName):
			return <PublicLayout>{element}</PublicLayout>
		case isCustomerPage(componentName):
			return (
				<AppLayout {...layoutProps}>
					<div className="mx-auto w-full max-w-3xl">{element}</div>
				</AppLayout>
			)
		case componentName.startsWith("auth/"):
			return <AuthLayout {...layoutProps}>{element}</AuthLayout>
		case componentName.startsWith("super/"):
			return (
				<AppLayout {...layoutProps}>
					<SuperLayout>{element}</SuperLayout>
				</AppLayout>
			)
		case componentName.startsWith("settings/"):
			return (
				<AppLayout {...layoutProps}>
					<SettingsLayout>{element}</SettingsLayout>
				</AppLayout>
			)
		default:
			return <AppLayout {...layoutProps}>{element}</AppLayout>
	}
}

function PageRenderer() {
	const page = usePage<Record<string, unknown>>()
	const dynamicLayoutProps = useLayoutProps()

	const PageComponent = useMemo(
		() => resolvePage(page.component),
		[page.component]
	)

	const staticLayoutProps =
		typeof (PageComponent as { layout?: unknown }).layout === "object" &&
		(PageComponent as { layout?: unknown }).layout !== null
			? ((PageComponent as { layout?: Record<string, unknown> }).layout ?? {})
			: {}

	const mergedLayoutProps = { ...staticLayoutProps, ...dynamicLayoutProps }

	return applyLayout(
		page.component,
		createElement(PageComponent, page.props),
		mergedLayoutProps
	)
}

// ─── Mount ───────────────────────────────────────────────────────────────────

// A shared link (e.g. "?ref=<userId>") can land on any page, the welcome
// page, straight on /register, anywhere, and the visitor might browse a bit
// before signing up, so the id is captured here on every load and held in
// localStorage until register.tsx (or the Google OAuth redirect) uses it.
// Key shared with queries/referrals.ts (REFERRAL_STORAGE_KEY).
const referralCode = new URLSearchParams(window.location.search).get("ref")

if (referralCode && /^[A-Za-z0-9-]{1,64}$/.test(referralCode)) {
	try {
		window.localStorage.setItem("referralCode", referralCode)
	} catch {
		// Storage unavailable (private mode): the referral is simply lost.
	}
}

const container = document.getElementById("app")

if (!container) {
	throw new Error("Unable to mount application: #app not found.")
}

type RootedContainer = HTMLElement & {
	_reactRoot?: ReturnType<typeof createRoot>
}

const rootedContainer = container as RootedContainer

if (!rootedContainer._reactRoot) {
	rootedContainer._reactRoot = createRoot(container)
}

rootedContainer._reactRoot.render(
	<StrictMode>
		<RouterProvider
			router={router}
			defaultPendingMs={0}
		/>
	</StrictMode>
)

if ("serviceWorker" in navigator) {
	const wb = new Workbox("/sw.js")

	// A new service worker is installed and waiting — don't force a reload
	// mid-session (that can drop an in-progress draft or scroll position).
	// Let the user pick the moment via the toast instead.
	wb.addEventListener("waiting", () => {
		toast("A new version is available", {
			duration: Infinity,
			action: {
				label: "Refresh",
				onClick: () => {
					wb.addEventListener("controlling", () => {
						window.location.reload()
					})
					wb.messageSkipWaiting()
				},
			},
		})
	})

	wb.register().catch(() => {
		// Ignore registration failures and keep the web app functional.
	})
}

initializeTheme()

configureEcho({
	broadcaster: "reverb",
	key: import.meta.env.VITE_REVERB_APP_KEY,
	wsHost: import.meta.env.VITE_REVERB_HOST,
	wsPort: import.meta.env.VITE_REVERB_PORT,
	wssPort: import.meta.env.VITE_REVERB_PORT,
	forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? "https") === "https",
	enabledTransports: ["ws", "wss"],
	authorizer: (channel) => {
		return {
			authorize: (socketId, callback) => {
				Axios.post("/api/broadcasting/auth", {
					socket_id: socketId,
					channel_name: channel.name,
				})
					.then((response) => callback(null, response.data))
					.catch((error: unknown) => {
						const callbackError =
							error instanceof Error
								? error
								: new Error("Broadcast auth failed")

						callback(callbackError, null)
					})
			},
		}
	},
})
