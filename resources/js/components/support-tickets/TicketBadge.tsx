import { cn } from "@/lib/utils"
import {
	ticketLabel,
	ticketPriorityClass,
	ticketStatusClass,
} from "@/queries/support-tickets"

type Props =
	| { status: string; priority?: never }
	| { priority: string | null; status?: never }

/** A ticket's status or priority as a coloured pill. */
export default function TicketBadge({ status, priority }: Props) {
	const isStatus = status !== undefined
	const value = isStatus ? status : priority

	return (
		<span
			className={cn(
				"inline-flex w-fit items-center rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap",
				isStatus ? ticketStatusClass(status) : ticketPriorityClass(priority)
			)}>
			{ticketLabel(value)}
		</span>
	)
}
