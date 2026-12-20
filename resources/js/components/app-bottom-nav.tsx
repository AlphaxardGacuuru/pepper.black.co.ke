import { Link } from "@/components/ui/link"
import { customerNavItems } from "@/components/app-sidebar"
import { useApp } from "@/contexts/AppContext"
import { useCurrentUrl } from "@/hooks/use-current-url"
import { detectPortal } from "@/lib/portal-context"
import { cn, toUrl } from "@/lib/utils"
import type { NavItem } from "@/types"

// Sibling routes can share a path prefix (/customer/orders and
// /customer/orders/abc), so a plain prefix match could leave two items
// active. The longest matching href wins, the more specific route.
function findActiveNavHref(pathname: string, items: NavItem[]): string | null {
	return items
		.map((item) => toUrl(item.href))
		.filter((href) => pathname === href || pathname.startsWith(`${href}/`))
		.reduce<string | null>(
			(best, href) => (best === null || href.length > best.length ? href : best),
			null
		)
}

/** The customer portal's nav on phones, where the sidebar is tucked away. */
export function AppBottomNav() {
	const { currentUrl } = useCurrentUrl()
	const { auth } = useApp()

	if (detectPortal(currentUrl) !== "customer") {
		return null
	}

	const navItems = customerNavItems.filter((item) =>
		item.visibleTo ? item.visibleTo(auth) : true
	)
	const activeHref = findActiveNavHref(currentUrl, navItems)

	return (
		<div className="pointer-events-none fixed inset-x-0 bottom-0 z-40 px-3 pb-3 md:hidden">
			<nav className="bg-sidebar text-sidebar-foreground border-sidebar-border pointer-events-auto mx-auto flex max-w-md items-center justify-around rounded-2xl border shadow-sm backdrop-blur supports-backdrop-filter:bg-sidebar/95">
				{navItems.map((item) => {
					const href = toUrl(item.href)
					const isActive = href === activeHref
					const Icon = item.icon

					return (
						<Link
							key={item.title}
							href={href}
							variant="unstyled"
							size="none"
							aria-current={isActive ? "page" : undefined}
							className="flex min-w-0 flex-1 justify-center">
							<span
								className={cn(
									"flex w-full flex-col items-center gap-1 rounded-2xl px-3 py-2 text-[11px] font-medium transition-colors",
									isActive
										? "bg-primary text-secondary"
										: "text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground"
								)}>
								<span
									className={cn(
										"flex size-11 items-center justify-center rounded-2xl border border-transparent transition-all",
										isActive ? "text-secondary" : "text-sidebar-foreground"
									)}>
									{Icon ? <Icon className="size-10" /> : null}
								</span>
								<span className="w-full truncate text-center">{item.title}</span>
							</span>
						</Link>
					)
				})}
			</nav>
		</div>
	)
}
