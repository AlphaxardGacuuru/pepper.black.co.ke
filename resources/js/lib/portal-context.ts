import type { User } from "@/types"
import {
	buildClientRoutePathSet,
	isClientRoutePath,
} from "@/router/page-routes"

const clientRoutePaths = buildClientRoutePathSet(
	Object.keys(import.meta.glob("../pages/**/*.tsx", { eager: false })),
	"../pages/"
)

export type PortalKind = "super" | "admin"

type PortalVisual = {
	kind: PortalKind
	label: string
	defaultHref: string
	headerClass: string
	shellClass: string
	badgeClass: string
}

const portalVisuals: Record<PortalKind, PortalVisual> = {
	super: {
		kind: "super",
		label: "Super",
		defaultHref: "/super/dashboard",
		headerClass: "bg-amber-50/85 dark:border-amber-500/30 dark:bg-amber-950/20",
		shellClass: "bg-background",
		badgeClass:
			"border-amber-300/70 bg-amber-100/85 text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-100",
	},
	admin: {
		kind: "admin",
		label: "Admin",
		defaultHref: "/admin/dashboard",
		headerClass: "bg-sky-100 dark:border-sky-500/30 dark:bg-sky-950/20",
		shellClass: "bg-background",
		badgeClass:
			"border-sky-300/70 bg-sky-100/85 text-sky-900 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-100",
	},
}

export function detectPortal(pathname: string): PortalKind {
	if (pathname.startsWith("/super")) {
		return "super"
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
 * Portals the switcher offers: super (super admins) and admin (everyone,
 * any user can run a kitchen). The current portal is always listed so the
 * switcher never hides where you are.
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

	portals.push("admin")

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
		/^\/(super|admin)(?=\/|$)/,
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
