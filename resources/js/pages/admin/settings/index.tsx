import type { LucideIcon } from "lucide-react"
import {
	Bell,
	ChevronRight,
	Palette,
	ShieldCheck,
	UserPlus,
	UserRound,
} from "lucide-react"
import {
	Card,
	CardContent,
	CardDescription,
	CardHeader,
	CardTitle,
} from "@/components/ui/card"
import { Link } from "@/components/ui/link"

type SettingsSection = {
	title: string
	description: string
	href: string
	icon: LucideIcon
}

const sections: SettingsSection[] = [
	{
		title: "Profile",
		description: "Your name, email address and phone number.",
		href: "/settings/profile",
		icon: UserRound,
	},
	{
		title: "Security",
		description: "Password and two-factor authentication.",
		href: "/settings/security",
		icon: ShieldCheck,
	},
	{
		title: "Notifications",
		description: "Choose which emails and push notifications you get.",
		href: "/settings/notifications",
		icon: Bell,
	},
	{
		title: "Appearance",
		description: "Light, dark or system theme.",
		href: "/settings/appearance",
		icon: Palette,
	},
	{
		title: "Referrals",
		description: "Your referral link and the kitchens you invited.",
		href: "/settings/referrals",
		icon: UserPlus,
	},
]

export default function SettingsIndexPage() {
	return (
		<div className="space-y-6">
			<Card>
				<CardHeader>
					<CardTitle>General settings</CardTitle>
					<CardDescription>
						Manage your account, security, notifications and billing.
					</CardDescription>
				</CardHeader>
				<CardContent>
					<div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
						{sections.map((section) => (
							<Link
								key={section.href}
								href={section.href}
								variant="unstyled"
								className="group flex items-center gap-4 rounded-xl border p-4 transition-colors hover:bg-accent">
								<span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
									<section.icon className="size-5" />
								</span>
								<span className="min-w-0 flex-1">
									<span className="block font-medium">{section.title}</span>
									<span className="block text-sm text-muted-foreground">
										{section.description}
									</span>
								</span>
								<ChevronRight className="size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
							</Link>
						))}
					</div>
				</CardContent>
			</Card>
		</div>
	)
}

SettingsIndexPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Settings", href: "/admin/settings" },
	],
}
