import { ArrowLeft } from "lucide-react"
import TicketDetails from "@/components/support-tickets/TicketDetails"
import { Card, CardContent } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { useSupportTicket } from "@/queries/support-tickets"

/** A ticket the user raised; Black support moves it through its statuses. */
export default function SupportTicketsShowPage({ id }: { id: string }) {
	const { data, isLoading, isError } = useSupportTicket(id)

	if (isError) {
		return (
			<Card>
				<CardContent className="space-y-4 py-10 text-center">
					<p className="text-muted-foreground">
						This support ticket couldn't be loaded. It may have been deleted or
						you may not have access to it.
					</p>
					<Link
						href="/admin/support-tickets"
						variant="outline"
						size="sm"
						icon={<ArrowLeft className="size-4" />}
						text="Back to support tickets"
					/>
				</CardContent>
			</Card>
		)
	}

	if (isLoading || !data) {
		return <Skeleton className="h-96 rounded-xl" />
	}

	return (
		<div className="space-y-4">
			<Link
				href="/admin/support-tickets"
				variant="outline"
				size="sm"
				icon={<ArrowLeft className="size-4" />}
				text="Back to support tickets"
			/>

			<TicketDetails ticket={data.data} />
		</div>
	)
}

SupportTicketsShowPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Support Tickets", href: "/admin/support-tickets" },
		{ title: "View Support Ticket", href: "" },
	],
}
