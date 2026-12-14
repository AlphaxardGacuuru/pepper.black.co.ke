import type { RouteHref } from "@/lib/utils"
import type { LucideIcon } from "lucide-react"
import type { User } from "./auth"

export type BreadcrumbItem = {
	title: string
	href: RouteHref
}

export type NavItem = {
	title: string
	href: RouteHref
	icon?: LucideIcon | null
	isActive?: boolean
	/** Opens in a new tab (for Laravel-rendered dashboards like Telescope). */
	newTab?: boolean
	/** Shown only when this returns true for the signed-in user (e.g. a gate from /api/auth). */
	visibleTo?: (auth: User | undefined) => boolean
}

/** A collapsible sidebar dropdown that groups related links. */
export type NavGroup = {
	title: string
	icon?: LucideIcon | null
	items: NavItem[]
}

export type NavEntry = NavItem | NavGroup
