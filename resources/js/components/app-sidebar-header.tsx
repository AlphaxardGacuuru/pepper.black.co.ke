import { Breadcrumbs } from "@/components/breadcrumbs"
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar"
import { ConnectionStatus } from "@/components/connection-status"
import { Link } from "@/components/ui/link"
import {
	DropdownMenu,
	DropdownMenuContent,
	DropdownMenuItem,
	DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu"
import {
	Select,
	SelectContent,
	SelectItem,
	SelectTrigger,
	SelectValue,
} from "@/components/ui/select"
import { useSidebar } from "@/components/ui/sidebar"
import { useApp } from "@/contexts/AppContext"
import { useCurrentUrl } from "@/hooks/use-current-url"
import { useInitials } from "@/hooks/use-initials"
import { isSuperAdmin } from "@/middleware/auth"
import {
	detectPortal,
	getAvailablePortals,
	getPortalHref,
	getPortalVisual,
	type PortalKind,
} from "@/lib/portal-context"
import { cn } from "@/lib/utils"
import { Check, ChevronDown, Shield, ShoppingBag, Store } from "lucide-react"
import type { LucideIcon } from "lucide-react"
import type { BreadcrumbItem as BreadcrumbItemType } from "@/types"
import { NotificationsBell } from "@/components/notifications-bell"
import { useKitchenOptions } from "@/queries/kitchens"

const portalIcons: Record<PortalKind, LucideIcon> = {
	super: Shield,
	admin: Store,
	customer: ShoppingBag,
}

const isNonEmptyList = (value: unknown): boolean =>
	Array.isArray(value) && value.length > 0

export function AppSidebarHeader({
	breadcrumbs = [],
	variant = "default",
}: {
	breadcrumbs?: BreadcrumbItemType[]
	variant?: "default" | "floating"
}) {
	const props = useApp()
	const { toggleSidebar } = useSidebar()
	const getInitials = useInitials()
	const { currentUrl } = useCurrentUrl()
	const currentPortal = detectPortal(currentUrl)
	const portalVisual = getPortalVisual(currentPortal)
	const isAdminRoute = currentUrl.startsWith("/admin/")
	const CurrentPortalIcon = portalIcons[currentPortal]
	const isCustomerPortal = currentPortal === "customer"
	const portals = props.auth
		? getAvailablePortals(props.auth, currentUrl, isSuperAdmin(props.auth))
		: []

	// A customer who runs no kitchen (owner or staff) and isn't the super
	// admin has nowhere else to switch to from the customer portal.
	const showPortals =
		Boolean(props.auth) &&
		(!isCustomerPortal ||
			isSuperAdmin(props.auth) ||
			isNonEmptyList(props.auth?.kitchenIds) ||
			isNonEmptyList(props.auth?.assignedKitchenIds))

	// Only the admin portal's kitchen picker needs them; guests on the
	// customer pages have no kitchens to list.
	const { data: kitchens = [] } = useKitchenOptions({
		enabled: isAdminRoute && Boolean(props.auth),
	})

	const showsKitchenPicker = isAdminRoute && kitchens.length > 0

	return (
		<header
			className={cn(
				"sticky top-0 z-30 flex shrink-0 flex-row flex-wrap items-center gap-2 py-3 md:flex-nowrap text-sidebar-foreground transition-[width,height] ease-linear md:h-16 md:py-0 md:group-has-data-[collapsible=icon]/sidebar-wrapper:h-12",
				variant === "default" &&
					"border-b border-sidebar-border bg-sidebar px-6 md:px-4",
				variant === "floating" &&
					"mx-2 mt-2 rounded-xl border border-white/40 bg-white/34 px-4 shadow-[0_20px_45px_-28px_rgba(15,23,42,0.45)] backdrop-blur-xl dark:border-white/12 dark:bg-slate-950/20",
				portalVisual.headerClass
			)}>
			<div className="flex min-w-0 flex-1 items-center gap-2">
				{props.auth && (
					<button
						type="button"
						onClick={toggleSidebar}
						aria-label="Toggle sidebar"
						className="relative flex size-9 shrink-0 items-center justify-center rounded-full transition-opacity hover:opacity-80">
						<Avatar className="size-9">
							<AvatarImage
								src={props.auth.avatar}
								alt={props.auth.name}
							/>
							<AvatarFallback className="text-xs">
								{getInitials(props.auth.name)}
							</AvatarFallback>
						</Avatar>
					</button>
				)}
				{/* No breadcrumbs on phones, nor in the customer portal, whose pages are one level deep. */}
				{!isCustomerPortal && (
					<div className="hidden min-w-0 flex-1 md:block">
						<Breadcrumbs breadcrumbs={breadcrumbs} />
					</div>
				)}
			</div>
			<div className="flex items-center justify-end gap-2">
				<ConnectionStatus />
				<NotificationsBell />
				{!props.auth && (
					<Link
						href="/login"
						variant="outline"
						size="sm">
						Log in
					</Link>
				)}
			</div>
			{/* On admin phones the kitchen picker and portal dropdown take their own row, at either end. */}
			<div
				className={cn(
					"flex items-center gap-2",
					showsKitchenPicker && "w-full justify-between md:w-auto md:justify-end"
				)}>
				{/* Kitchens Dropdown Start */}
				{showsKitchenPicker && (
					<Select
						value={props.selectedKitchenId}
						onValueChange={props.setSelectedKitchenId}>
						<SelectTrigger
							className="w-40"
							size="sm">
							<SelectValue />
						</SelectTrigger>
						<SelectContent>
							<SelectItem value="All">All kitchens</SelectItem>
							{kitchens.map((kitchen) => (
								<SelectItem
									key={kitchen.id}
									value={kitchen.id}
									className="cursor-pointer">
									{kitchen.name}
								</SelectItem>
							))}
						</SelectContent>
					</Select>
				)}
				{/* Kitchens Dropdown End */}
				{/* Portal Dropdown Start */}
				{showPortals && (
					<DropdownMenu>
						<DropdownMenuTrigger asChild>
							<button
								type="button"
								className={cn(
									"inline-flex h-9 items-center gap-2 rounded-lg border px-3 text-xs font-semibold tracking-wide transition-colors",
									portalVisual.badgeClass
								)}>
								<CurrentPortalIcon className="size-3.5" />
								<span>{portalVisual.label} Portal</span>
								<ChevronDown className="size-3.5 opacity-80" />
							</button>
						</DropdownMenuTrigger>
						<DropdownMenuContent
							align="end"
							className="w-56 rounded-lg">
							{portals.map((portal) => {
								const menuPortalVisual = getPortalVisual(portal)
								const MenuPortalIcon = portalIcons[portal]
								const isCurrentPortal = portal === currentPortal

								return (
									<DropdownMenuItem
										key={portal}
										asChild>
										<Link
											variant="unstyled"
											className={cn(
												"flex w-full items-center justify-between rounded-sm px-2 py-1.5",
												isCurrentPortal && "bg-accent"
											)}
											href={getPortalHref(portal, currentUrl)}>
											<span className="flex items-center gap-2">
												<MenuPortalIcon className="size-4" />
												<span>{menuPortalVisual.label} Portal</span>
											</span>
											{isCurrentPortal && <Check className="size-4" />}
										</Link>
									</DropdownMenuItem>
								)
							})}
						</DropdownMenuContent>
					</DropdownMenu>
				)}
				{/* Portal Dropdown End */}
			</div>
		</header>
	)
}
