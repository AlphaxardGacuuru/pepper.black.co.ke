import type { User } from "@/types"
import {
	buildClientRoutePathSet,
	isClientRoutePath,
} from "@/router/page-routes"

const clientRoutePaths = buildClientRoutePathSet(
	Object.keys(import.meta.glob("../pages/**/*.tsx", { eager: false })),
	"../pages/"
)

export type PortalKind = "super" | "admin" | "customer"

type PortalVisual = {
	kind: PortalKind
	label: string
	defaultHref: string
	headerClass: string
	shellClass: string
	badgeClass: string
}

/** Every portal's header and switcher badge share the brand's primary colour. */
const PRIMARY_HEADER_CLASS =
	"bg-primary/10 dark:border-primary/30 dark:bg-primary/10"
const PRIMARY_BADGE_CLASS =
	"border-primary/30 bg-primary/10 text-primary dark:border-primary/30 dark:bg-primary/15"

const portalVisuals: Record<PortalKind, PortalVisual> = {
	super: {
		kind: "super",
		label: "Super",
		defaultHref: "/super/dashboard",
		headerClass: PRIMARY_HEADER_CLASS,
		shellClass: "bg-background",
		badgeClass: PRIMARY_BADGE_CLASS,
	},
	admin: {
		kind: "admin",
		label: "Admin",
		defaultHref: "/admin/dashboard",
		headerClass: PRIMARY_HEADER_CLASS,
		shellClass: "bg-background",
		badgeClass: PRIMARY_BADGE_CLASS,
	},
	customer: {
		kind: "customer",
		label: "Customer",
		defaultHref: "/customer/dashboard",
		headerClass: PRIMARY_HEADER_CLASS,
		shellClass: "bg-background",
		badgeClass: PRIMARY_BADGE_CLASS,
	},
}

export function detectPortal(pathname: string): PortalKind {
	if (pathname.startsWith("/super")) {
		return "super"
	}

	if (pathname.startsWith("/customer")) {
		return "customer"
	}

	return "admin"
}

export function getPortalVisual(portal: PortalKind): PortalVisual {
	return portalVisuals[portal]
}

/** Where a user lands after signing in: their kitchens. */
export function homePortalHref(): string {
	return portalVisuals.admin.defaultHref
}

/**
 * Portals the switcher offers: super (super admins), admin (everyone, any
 * user can run a kitchen) and customer (everyone, any user can order). The
 * current portal is always listed so the switcher never hides where you are.
 */
export function getAvailablePortals(
	auth: User | undefined,
	pathname: string,
	isSuperAdmin: boolean
): PortalKind[] {
	if (!auth) {
		return []
	}

	const currentPortal = detectPortal(pathname)
	const portals: PortalKind[] = []

	if (isSuperAdmin) {
		portals.push("super")
	}

	portals.push("admin", "customer")

	if (!portals.includes(currentPortal)) {
		portals.push(currentPortal)
	}

	return portals
}

export function getPortalHref(
	targetPortal: PortalKind,
	currentPath: string
): string {
	const currentPathWithoutQuery = currentPath.split("?")[0] ?? currentPath
	const currentPathWithoutHash =
		currentPathWithoutQuery.split("#")[0] ?? currentPathWithoutQuery

	const switchedPath = currentPathWithoutHash.replace(
		/^\/(super|admin|customer)(?=\/|$)/,
		`/${targetPortal}`
	)

	// Stay on the same page in the other portal only when it has one
	// (e.g. /admin/dashboard -> /super/dashboard); otherwise go to its home.
	if (
		switchedPath !== currentPathWithoutHash &&
		isClientRoutePath(switchedPath, clientRoutePaths)
	) {
		return switchedPath
	}

	return getPortalVisual(targetPortal).defaultHref
}
