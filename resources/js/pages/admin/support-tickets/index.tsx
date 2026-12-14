import { Plus } from "lucide-react"
import SupportTicketList from "@/components/support-tickets/SupportTicketList"
import { Link } from "@/components/ui/link"
import { Card, CardContent } from "@/components/ui/card"
import { Mail, Phone, MessageCircle, MessageSquareText } from "lucide-react"
import { useApp } from "@/contexts/AppContext"
import { kitchenFilter } from "@/queries/kitchens"
import type { LucideIcon } from "lucide-react"

const SUPPORT_PHONE = "+254700364446"
const SUPPORT_PHONE_LABEL = "+254 700 364446"
const SUPPORT_EMAIL = "al@pepper.black.co.ke"

type Channel = {
	title: string
	description: string
	detail: string
	href: string
	icon: LucideIcon
	external?: boolean
}

const CHANNELS: Channel[] = [
	{
		title: "Call us",
		description: "Talk to the Black Pepper team.",
		detail: SUPPORT_PHONE_LABEL,
		href: `tel:${SUPPORT_PHONE}`,
		icon: Phone,
	},
	{
		title: "WhatsApp",
		description: "Chat with us on WhatsApp.",
		detail: SUPPORT_PHONE_LABEL,
		href: `https://wa.me/${SUPPORT_PHONE.replace("+", "")}`,
		icon: MessageCircle,
		external: true,
	},
	{
		title: "SMS",
		description: "Send us a text message.",
		detail: SUPPORT_PHONE_LABEL,
		href: `sms:${SUPPORT_PHONE}`,
		icon: MessageSquareText,
	},
	{
		title: "Email",
		description: "Write to us and we'll get back to you.",
		detail: SUPPORT_EMAIL,
		href: `mailto:${SUPPORT_EMAIL}`,
		icon: Mail,
	},
]

export default function SupportTicketsIndexPage() {
	const { selectedKitchenId } = useApp()

	return (
		<>
			<SupportTicketList
				basePath="/admin/support-tickets"
				kitchenId={kitchenFilter(selectedKitchenId)}
				showRaiser={false}
				actions={
					<Link
						href="/admin/support-tickets/create"
						variant="solid"
						size="sm"
						icon={<Plus className="size-4" />}
						text="New ticket"
					/>
				}
			/>
			<div className="space-y-6">
				<div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
					{CHANNELS.map((channel) => (
						<a
							key={channel.title}
							href={channel.href}
							target={channel.external ? "_blank" : undefined}
							rel={channel.external ? "noreferrer" : undefined}
							className="group rounded-xl focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none">
							<Card className="h-full transition-shadow group-hover:shadow-md">
								<CardContent className="space-y-3">
									<div className="w-fit rounded-lg bg-primary/10 p-2 text-primary">
										<channel.icon className="size-5" />
									</div>
									<div>
										<p className="font-semibold">{channel.title}</p>
										<p className="text-sm text-muted-foreground">
											{channel.description}
										</p>
									</div>
									<p className="text-sm font-medium break-all text-primary">
										{channel.detail}
									</p>
								</CardContent>
							</Card>
						</a>
					))}
				</div>
			</div>
		</>
	)
}

SupportTicketsIndexPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Support Tickets", href: "/admin/support-tickets" },
	],
}
