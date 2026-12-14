import { ArrowLeft, Settings2 } from "lucide-react"
import SectionHeader from "@/components/kitchens/SectionHeader"
import TicketDetails from "@/components/support-tickets/TicketDetails"
import TicketUpdateForm from "@/components/support-tickets/TicketUpdateForm"
import { Card, CardContent, CardHeader } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { useSupportTicket } from "@/queries/support-tickets"

/** A kitchen owner's ticket, with the status, priority and category controls. */
export default function SuperSupportTicketsShowPage({ id }: { id: string }) {
	const { data, isLoading, isError } = useSupportTicket(id)

	if (isError) {
		return (
			<Card>
				<CardContent className="space-y-4 py-10 text-center">
					<p className="text-muted-foreground">
						This support ticket couldn't be loaded. It may have been deleted.
					</p>
					<Link
						href="/super/support-tickets"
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
		return (
			<div className="grid gap-6 lg:grid-cols-3">
				<Skeleton className="h-96 rounded-xl lg:col-span-2" />
				<Skeleton className="h-72 rounded-xl" />
			</div>
		)
	}

	const ticket = data.data

	return (
		<div className="space-y-4">
			<Link
				href="/super/support-tickets"
				variant="outline"
				size="sm"
				icon={<ArrowLeft className="size-4" />}
				text="Back to support tickets"
			/>

			<div className="grid gap-6 lg:grid-cols-3">
				<TicketDetails
					ticket={ticket}
					className="min-w-0 lg:col-span-2"
				/>

				<Card className="h-fit">
					<CardHeader>
						<SectionHeader
							icon={Settings2}
							title="Manage ticket"
						/>
					</CardHeader>
					<CardContent>
						<TicketUpdateForm
							key={`${ticket.status}-${ticket.priority}-${ticket.category}`}
							ticket={ticket}
							options={data}
						/>
					</CardContent>
				</Card>
			</div>
		</div>
	)
}

SuperSupportTicketsShowPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/super/dashboard" },
		{ title: "Support Tickets", href: "/super/support-tickets" },
		{ title: "View Support Ticket", href: "" },
	],
}
