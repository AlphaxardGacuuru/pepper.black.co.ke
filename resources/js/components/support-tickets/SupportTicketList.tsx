import { useState } from "react"
import type { ReactNode } from "react"
import type { ColumnDef } from "@tanstack/react-table"
import {} from "lucide-react"
import HeroHeading from "@/components/hero-heading"
import HeroIcon from "@/components/hero-icon"
import TicketBadge from "@/components/support-tickets/TicketBadge"
import { useDebouncedValue } from "@/components/super/use-debounced-value"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { DataTable } from "@/components/ui/data-table"
import { Input } from "@/components/ui/input"
import { Link } from "@/components/ui/link"
import { SelectField, SelectItem } from "@/components/ui/select"
import { Skeleton } from "@/components/ui/skeleton"
import {
	ticketLabel,
	useSupportTickets,
	type SupportTicket,
} from "@/queries/support-tickets"

const ALL = "all"

type Props = {
	/** Where ticket pages live, e.g. "/admin/support-tickets". */
	basePath: string
	kitchenId?: string
	/** Shown in the table header (e.g. a "New ticket" link). */
	actions?: ReactNode
	/** Show who raised each ticket and for which kitchen. */
	showRaiser?: boolean
}

/** Ticket totals, filters and a paginated, responsive ticket table. */
export default function SupportTicketList({
	basePath,
	kitchenId,
	actions,
	showRaiser = true,
}: Props) {
	const [numberQuery, setNumberQuery] = useState("")
	const [subjectQuery, setSubjectQuery] = useState("")
	const [category, setCategory] = useState("")
	const [priority, setPriority] = useState("")
	const [status, setStatus] = useState("")
	const [page, setPage] = useState(1)
	const [perPage, setPerPage] = useState(20)

	const number = useDebouncedValue(numberQuery)
	const subject = useDebouncedValue(subjectQuery)

	const { data: tickets, isLoading } = useSupportTickets({
		kitchenId,
		number,
		subject,
		category,
		priority,
		status,
		page,
		perPage,
	})

	const filterSelect = (
		label: string,
		value: string,
		onChange: (value: string) => void,
		options: string[] | undefined
	) => (
		<SelectField
			label={label}
			value={value || ALL}
			onValueChange={(next) => {
				onChange(next === ALL ? "" : next)
				setPage(1)
			}}>
			<SelectItem value={ALL}>All</SelectItem>
			{(options ?? []).map((option) => (
				<SelectItem
					key={option}
					value={option}>
					{ticketLabel(option)}
				</SelectItem>
			))}
		</SelectField>
	)

	const columns: ColumnDef<SupportTicket>[] = [
		{
			accessorKey: "number",
			header: "Number",
			enableSorting: false,
			cell: ({ row }) => (
				<Link
					href={`${basePath}/${row.original.id}/show`}
					variant="text"
					size="none"
					className="font-medium normal-case">
					{row.original.number}
				</Link>
			),
		},
		...(showRaiser
			? [
					{
						id: "raiser",
						header: "Raised by",
						enableSorting: false,
						cell: ({ row }) => (
							<div>
								<p className="font-medium">{row.original.userName}</p>
								<p className="text-xs text-muted-foreground">
									{row.original.kitchenName ?? "No kitchen"}
								</p>
							</div>
						),
					} satisfies ColumnDef<SupportTicket>,
				]
			: []),
		{
			accessorKey: "category",
			header: "Category",
			enableSorting: false,
			cell: ({ row }) => ticketLabel(row.original.category),
		},
		{
			accessorKey: "subject",
			header: "Subject",
			enableSorting: false,
		},
		{
			accessorKey: "priority",
			header: "Priority",
			enableSorting: false,
			cell: ({ row }) => <TicketBadge priority={row.original.priority} />,
		},
		{
			accessorKey: "status",
			header: "Status",
			enableSorting: false,
			cell: ({ row }) => <TicketBadge status={row.original.status} />,
		},
		{
			accessorKey: "createdAt",
			header: "Created",
			enableSorting: false,
			cell: ({ row }) => (
				<span className="text-muted-foreground">{row.original.createdAt}</span>
			),
		},
	]

	return (
		<div className="space-y-6">
			{/* Data Start */}
			<Card className="overflow-hidden">
				<CardContent className="flex items-center justify-between gap-4">
					<HeroHeading
						heading="Total Support Tickets"
						data={tickets?.meta.total}
					/>
					<HeroIcon icon="Ticket" />
				</CardContent>
			</Card>
			{/* Data End */}

			{/* Filters Start */}
			<Card>
				<CardContent className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
					<Input
						id="ticket-number-search"
						type="search"
						label="Search by number"
						value={numberQuery}
						onChange={(event) => {
							setNumberQuery(event.target.value)
							setPage(1)
						}}
					/>
					<Input
						id="ticket-subject-search"
						type="search"
						label="Search by subject"
						value={subjectQuery}
						onChange={(event) => {
							setSubjectQuery(event.target.value)
							setPage(1)
						}}
					/>
					{filterSelect("Category", category, setCategory, tickets?.categories)}
					{filterSelect("Priority", priority, setPriority, tickets?.priorities)}
					{filterSelect("Status", status, setStatus, tickets?.statuses)}
				</CardContent>
			</Card>
			{/* Filters End */}

			<Card className="overflow-hidden">
				<CardHeader className="pb-4">
					<div className="flex flex-wrap items-center justify-between gap-3">
						<CardTitle>Support Tickets</CardTitle>
						{actions}
					</div>
				</CardHeader>
				<CardContent>
					{/* Scrolls sideways on small screens */}
					<div className="w-0 min-w-full">
						{isLoading ? (
							<div className="space-y-2">
								{Array.from({ length: 5 }).map((_, index) => (
									<Skeleton
										key={index}
										className="h-10 w-full"
									/>
								))}
							</div>
						) : (
							<DataTable
								columns={columns}
								data={tickets?.data ?? []}
								emptyMessage="No support tickets found"
								pagination={{
									currentPage: tickets?.meta.current_page ?? 1,
									lastPage: tickets?.meta.last_page ?? 1,
									total: tickets?.meta.total ?? 0,
									pageSize: perPage,
									onPageChange: setPage,
									onPageSizeChange: (size) => {
										setPerPage(size)
										setPage(1)
									},
								}}
								showHref={(ticket) => `${basePath}/${ticket.id}/show`}
								getItemLabel={(ticket) => ticket.number}
							/>
						)}
					</div>
				</CardContent>
			</Card>
		</div>
	)
}
