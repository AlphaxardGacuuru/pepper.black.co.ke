import { ChevronRight } from "lucide-react"
import { Link } from "@/components/ui/link"
import { toUrl } from "@/lib/utils"
import {
	Collapsible,
	CollapsibleContent,
	CollapsibleTrigger,
} from "@/components/ui/collapsible"
import {
	SidebarGroup,
	SidebarGroupLabel,
	SidebarMenu,
	SidebarMenuButton,
	SidebarMenuItem,
	SidebarMenuSub,
	SidebarMenuSubButton,
	SidebarMenuSubItem,
	useSidebar,
} from "@/components/ui/sidebar"
import { AVATAR_ALIGNED_ITEM } from "@/components/nav-user"
import { useApp } from "@/contexts/AppContext"
import { useCurrentUrl } from "@/hooks/use-current-url"
import type { NavEntry, NavGroup, NavItem } from "@/types"

export function isNavGroup(entry: NavEntry): entry is NavGroup {
	return "items" in entry
}

export function NavMain({ items = [] }: { items: NavEntry[] }) {
	const { auth } = useApp()
	const { isCurrentOrParentUrl } = useCurrentUrl()
	const { isMobile, state, setOpen, setOpenMobile } = useSidebar()

	const isVisible = (item: NavItem): boolean =>
		item.visibleTo ? item.visibleTo(auth) : true

	/** Hide links the user may not see, and groups left with no links. */
	const visibleItems = items
		.map((entry) =>
			isNavGroup(entry)
				? { ...entry, items: entry.items.filter(isVisible) }
				: entry
		)
		.filter((entry) =>
			isNavGroup(entry) ? entry.items.length > 0 : isVisible(entry)
		)

	/**
	 * A group's link is active for its own pages, unless a sibling with a
	 * longer path matches (e.g. /super/crm vs /super/crm/leads).
	 */
	function isActiveChild(siblings: NavItem[], child: NavItem): boolean {
		const href = toUrl(child.href)

		return (
			isCurrentOrParentUrl(href) &&
			!siblings.some((sibling) => {
				const siblingHref = toUrl(sibling.href)

				return (
					siblingHref.length > href.length &&
					siblingHref.startsWith(href) &&
					isCurrentOrParentUrl(siblingHref)
				)
			})
		)
	}

	function closeSidebar(): void {
		if (isMobile) {
			setOpenMobile(false)

			return
		}

		setOpen(false)
	}

	return (
		<SidebarGroup className="px-2 py-0">
			<SidebarGroupLabel>Platform</SidebarGroupLabel>
			<SidebarMenu>
				{visibleItems.map((item) => {
					if (!isNavGroup(item)) {
						return (
							<SidebarMenuItem key={item.title}>
								<SidebarMenuButton
									asChild
									isActive={isCurrentOrParentUrl(item.href)}
									tooltip={{ children: item.title }}
									className={AVATAR_ALIGNED_ITEM}>
									<Link
										variant="unstyled"
										href={toUrl(item.href)}
										target={item.newTab ? "_blank" : undefined}
										rel={item.newTab ? "noopener" : undefined}
										onClick={closeSidebar}>
										{item.icon && <item.icon />}
										<span>{item.title}</span>
									</Link>
								</SidebarMenuButton>
							</SidebarMenuItem>
						)
					}

					const isGroupActive = item.items.some((child) =>
						isCurrentOrParentUrl(child.href)
					)

					return (
						<Collapsible
							key={item.title}
							defaultOpen={isGroupActive}
							className="group/collapsible">
							<SidebarMenuItem>
								<CollapsibleTrigger asChild>
									<SidebarMenuButton
										isActive={isGroupActive}
										tooltip={{ children: item.title }}
										className={AVATAR_ALIGNED_ITEM}
										onClick={() => state === "collapsed" && setOpen(true)}>
										{item.icon && <item.icon />}
										<span>{item.title}</span>
										<ChevronRight className="ml-auto size-4 transition-transform group-data-[state=open]/collapsible:rotate-90" />
									</SidebarMenuButton>
								</CollapsibleTrigger>
								<CollapsibleContent>
									<SidebarMenuSub>
										{item.items.map((child) => (
											<SidebarMenuSubItem key={child.title}>
												<SidebarMenuSubButton
													asChild
													isActive={isActiveChild(item.items, child)}>
													<Link
														variant="unstyled"
														href={toUrl(child.href)}
														target={child.newTab ? "_blank" : undefined}
														rel={child.newTab ? "noopener" : undefined}
														onClick={closeSidebar}>
														{child.icon && <child.icon className="size-4" />}
														<span>{child.title}</span>
													</Link>
												</SidebarMenuSubButton>
											</SidebarMenuSubItem>
										))}
									</SidebarMenuSub>
								</CollapsibleContent>
							</SidebarMenuItem>
						</Collapsible>
					)
				})}
			</SidebarMenu>
		</SidebarGroup>
	)
}
