import type { ReactNode } from "react"
import { FileText, Paperclip } from "lucide-react"
import SectionHeader from "@/components/kitchens/SectionHeader"
import TicketBadge from "@/components/support-tickets/TicketBadge"
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { useInitials } from "@/hooks/use-initials"
import {
	ticketAttachments,
	ticketLabel,
	type SupportTicket,
} from "@/queries/support-tickets"

function Detail({ label, value }: { label: string; value: ReactNode }) {
	return (
		<div className="min-w-0">
			<dt className="text-xs tracking-wide text-muted-foreground uppercase">
				{label}
			</dt>
			<dd className="mt-1 break-words">{value}</dd>
		</div>
	)
}

type Props = {
	ticket: SupportTicket
	/** Shown under the title (e.g. the raiser's delete button). */
	actions?: ReactNode
	className?: string
}

/** A ticket's subject, raiser, details, description and attachments. */
export default function TicketDetails({ ticket, actions, className }: Props) {
	const getInitials = useInitials()
	const attachments = ticketAttachments(ticket.attachments)

	return (
		<Card className={className}>
			<CardHeader>
				<div className="flex flex-wrap items-start justify-between gap-3">
					<div className="min-w-0">
						<p className="text-sm font-medium text-primary">{ticket.number}</p>
						<CardTitle className="mt-1 text-xl break-words">
							{ticket.subject}
						</CardTitle>
					</div>
					<TicketBadge status={ticket.status} />
				</div>
				{actions && <div className="flex flex-wrap gap-2 pt-2">{actions}</div>}
			</CardHeader>
			<CardContent className="space-y-6">
				<div className="flex items-center gap-3 rounded-lg border p-3">
					<Avatar className="size-10">
						{ticket.userAvatar && (
							<AvatarImage
								src={ticket.userAvatar}
								alt={ticket.userName ?? ""}
							/>
						)}
						<AvatarFallback>{getInitials(ticket.userName ?? "")}</AvatarFallback>
					</Avatar>
					<div className="min-w-0">
						<p className="truncate font-semibold">{ticket.userName}</p>
						<p className="truncate text-sm text-muted-foreground">
							{ticket.kitchenName ?? "No kitchen"}
						</p>
					</div>
				</div>

				<dl className="grid grid-cols-2 gap-4 sm:grid-cols-4">
					<Detail
						label="Category"
						value={ticketLabel(ticket.category)}
					/>
					<Detail
						label="Priority"
						value={<TicketBadge priority={ticket.priority} />}
					/>
					<Detail
						label="Status"
						value={ticketLabel(ticket.status)}
					/>
					<Detail
						label="Created"
						value={ticket.createdAt}
					/>
				</dl>

				<div className="space-y-2">
					<SectionHeader
						icon={FileText}
						title="Description"
					/>
					<p className="text-sm whitespace-pre-line text-muted-foreground">
						{ticket.description || "No description given."}
					</p>
				</div>

				<div className="space-y-3">
					<SectionHeader
						icon={Paperclip}
						title={`Attachments (${attachments.length})`}
					/>
					{attachments.length > 0 ? (
						<div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
							{attachments.map((attachment) => (
								<a
									key={attachment.href}
									href={attachment.href}
									target="_blank"
									rel="noreferrer"
									className="group overflow-hidden rounded-lg border transition-shadow hover:shadow-md">
									{attachment.isImage ? (
										<img
											src={attachment.href}
											alt={attachment.name}
											className="h-32 w-full object-cover"
										/>
									) : (
										<div className="flex h-32 items-center justify-center bg-muted">
											<FileText className="size-10 text-muted-foreground" />
										</div>
									)}
									<p className="truncate px-2 py-1.5 text-xs text-muted-foreground group-hover:text-foreground">
										{attachment.name}
									</p>
								</a>
							))}
						</div>
					) : (
						<p className="text-sm text-muted-foreground">No attachments.</p>
					)}
				</div>
			</CardContent>
		</Card>
	)
}
