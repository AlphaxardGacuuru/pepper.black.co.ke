import { Link } from "@/components/ui/link"
import {
	Activity,
	ClipboardList,
	Download,
	Gauge,
	Home,
	KeyRound,
	LayoutDashboard,
	Settings,
	Share2,
	ShieldCheck,
	Store,
	Telescope,
	Ticket,
	UserCog,
	Users,
	UtensilsCrossed,
} from "lucide-react"
import AppLogo from "@/components/app-logo"
import AppLogoMark from "@/components/app-logo-mark"
import { NavFooter } from "@/components/nav-footer"
import { NavMain } from "@/components/nav-main"
import { NavUser } from "@/components/nav-user"
import { useCurrentUrl } from "@/hooks/use-current-url"
import { detectPortal, getPortalVisual } from "@/lib/portal-context"
import {
	Sidebar,
	SidebarContent,
	SidebarFooter,
	SidebarHeader,
	SidebarMenu,
	SidebarMenuButton,
	SidebarMenuItem,
	useSidebar,
} from "@/components/ui/sidebar"
const DASHBOARD_URL = "/admin/dashboard"
import type { NavEntry, NavItem } from "@/types"

export const mainNavItems: NavEntry[] = [
	{
		title: "Dashboard",
		href: DASHBOARD_URL,
		icon: Home,
	},
	{
		title: "Orders",
		href: "/admin/orders",
		icon: ClipboardList,
	},
	{
		title: "Menu",
		href: "/admin/menu",
		icon: UtensilsCrossed,
	},
	{
		title: "Kitchens",
		href: "/admin/kitchens",
		icon: Store,
	},
	{
		title: "Staff",
		href: "/admin/staff",
		icon: UserCog,
	},
	{
		title: "Roles",
		href: "/admin/roles",
		icon: ShieldCheck,
	},
	{
		title: "Support tickets",
		href: "/admin/support-tickets",
		icon: Ticket,
	},
]

/** The super admin portal: the platform owner's tools. */
export const superNavItems: NavEntry[] = [
	{
		title: "Dashboard",
		href: "/super/dashboard",
		icon: LayoutDashboard,
	},
	{
		title: "Users",
		href: "/super/users",
		icon: Users,
	},
	{
		title: "Staff",
		href: "/super/staff",
		icon: UserCog,
	},
	{
		title: "Roles",
		href: "/super/roles",
		icon: KeyRound,
	},
	{
		title: "Referrals",
		href: "/super/referrals",
		icon: Share2,
	},
	{
		title: "Support tickets",
		href: "/super/support-tickets",
		icon: Ticket,
	},
	{
		title: "Monitoring",
		icon: Activity,
		items: [
			{
				title: "Telescope",
				href: "/telescope",
				newTab: true,
				icon: Telescope,
			},
			{
				title: "Horizon",
				href: "/horizon",
				newTab: true,
				icon: Activity,
			},
			{
				title: "Pulse",
				href: "/pulse",
				newTab: true,
				icon: Gauge,
			},
		],
	},
	{
		title: "Settings",
		href: "/super/settings",
		icon: Settings,
	},
]

const footerNavItems: NavItem[] = [
	{
		title: "Get App",
		href: "/get-app",
		icon: Download,
	},
]

export function AppSidebar() {
	const { state } = useSidebar()
	const { currentUrl } = useCurrentUrl()
	const currentPortal = detectPortal(currentUrl)
	const homeHref = getPortalVisual(currentPortal).defaultHref

	return (
		<Sidebar
			side="left"
			collapsible="icon"
			variant="floating">
			<SidebarHeader>
				<div className="flex items-center">
					<SidebarMenu className="min-w-0 flex-1">
						<SidebarMenuItem>
							<SidebarMenuButton
								size="lg"
								asChild>
								<Link href={homeHref}>
									{state === "collapsed" ? (
										<div className="flex justify-center w-full text-sidebar-primary-foreground">
											<AppLogoMark className="fill-current text-primary" />
										</div>
									) : (
										<AppLogo />
									)}
								</Link>
							</SidebarMenuButton>
						</SidebarMenuItem>
					</SidebarMenu>
				</div>
			</SidebarHeader>

			<SidebarContent>
				{currentPortal === "admin" && <NavMain items={mainNavItems} />}
				{currentPortal === "super" && <NavMain items={superNavItems} />}
			</SidebarContent>

			<SidebarFooter>
				<NavFooter
					items={footerNavItems}
					className="mt-auto"
				/>
				<NavUser />
			</SidebarFooter>
		</Sidebar>
	)
}
