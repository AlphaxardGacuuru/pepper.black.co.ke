import SupportTicketList from "@/components/support-tickets/SupportTicketList"

/** Every kitchen owner's tickets to Black (super portal scope). */
export default function SuperSupportTicketsIndexPage() {
	return <SupportTicketList basePath="/super/support-tickets" />
}

SuperSupportTicketsIndexPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/super/dashboard" },
		{ title: "Support Tickets", href: "/super/support-tickets" },
	],
}
