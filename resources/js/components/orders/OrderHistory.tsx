import { useState } from "react"
import type { ColumnDef } from "@tanstack/react-table"
import { kes } from "@/components/kitchens/amounts"
import OrderDetailsSheet from "@/components/orders/OrderDetailsSheet"
import OrderStatusBadge from "@/components/orders/OrderStatusBadge"
import { useDebouncedValue } from "@/components/super/use-debounced-value"
import { Card, CardContent } from "@/components/ui/card"
import { DataTable } from "@/components/ui/data-table"
import { Input } from "@/components/ui/input"
import { SelectField, SelectItem } from "@/components/ui/select"
import { Skeleton } from "@/components/ui/skeleton"
import {
	ORDER_STATUSES,
	ORDER_STATUS_LABELS,
	PAYMENT_METHOD_LABELS,
	orderDestination,
	orderTime,
	useOrders,
	type Order,
} from "@/queries/orders"

const ALL = "all"

/**
 * Every order, newest first, searchable by customer, house or number.
 * Clicking one shows who did what to it.
 */
export default function OrderHistory({ kitchenId }: { kitchenId?: string }) {
	const [searchQuery, setSearchQuery] = useState("")
	const [status, setStatus] = useState(ALL)
	const [date, setDate] = useState("")
	const [page, setPage] = useState(1)
	const [perPage, setPerPage] = useState(20)
	const [openOrder, setOpenOrder] = useState<Order | null>(null)

	const search = useDebouncedValue(searchQuery)

	const { data: orders, isLoading } = useOrders({
		kitchenId,
		search,
		status: status === ALL ? undefined : status,
		date,
		page,
		perPage,
	})

	const columns: ColumnDef<Order>[] = [
		{
			id: "reference",
			header: "Order",
			cell: ({ row }) => (
				<button
					type="button"
					className="cursor-pointer text-left"
					onClick={() => setOpenOrder(row.original)}>
					<p className="font-medium text-primary hover:underline">
						{row.original.reference}
					</p>
					<p className="text-xs text-muted-foreground">
						{orderTime(row.original.createdAt)}
					</p>
				</button>
			),
		},
		{
			id: "customer",
			header: "Customer",
			cell: ({ row }) => (
				<div>
					<p className="font-medium">{row.original.customerName}</p>
					<p className="text-xs text-muted-foreground">
						{orderDestination(row.original)} · {row.original.customerPhone}
					</p>
				</div>
			),
		},
		{
			id: "items",
			header: "Items",
			cell: ({ row }) => (
				<span className="text-sm">
					{row.original.items
						.map((item) => `${item.quantity}× ${item.name}`)
						.join(", ")}
				</span>
			),
		},
		{
			id: "total",
			header: "Total",
			cell: ({ row }) => (
				<div className="whitespace-nowrap">
					<p className="tabular-nums">{kes(row.original.total)}</p>
					<p className="text-xs text-muted-foreground">
						{PAYMENT_METHOD_LABELS[row.original.paymentMethod]}
						{row.original.isPaid ? " · Paid" : " · Not paid"}
					</p>
				</div>
			),
		},
		{
			id: "status",
			header: "Status",
			cell: ({ row }) => (
				<OrderStatusBadge
					status={row.original.status}
					fulfilment={row.original.fulfilment}
				/>
			),
		},
	]

	return (
		<Card className="overflow-hidden">
			<CardContent className="space-y-4">
				{/* Filters Start */}
				<div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
					{/* Search Start */}
					<Input
						type="search"
						label="Search customer, house or #"
						value={searchQuery}
						onChange={(event) => {
							setSearchQuery(event.target.value)
							setPage(1)
						}}
					/>
					{/* Search End */}
					{/* Status Start */}
					<SelectField
						label="Status"
						value={status}
						onValueChange={(value) => {
							setStatus(value)
							setPage(1)
						}}>
						<SelectItem value={ALL}>All statuses</SelectItem>
						{ORDER_STATUSES.map((option) => (
							<SelectItem
								key={option}
								value={option}>
								{ORDER_STATUS_LABELS[option]}
							</SelectItem>
						))}
					</SelectField>
					{/* Status End */}
					{/* Date Start */}
					<Input
						type="date"
						label="Date"
						value={date}
						onChange={(event) => {
							setDate(event.target.value)
							setPage(1)
						}}
					/>
					{/* Date End */}
				</div>
				{/* Filters End */}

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
							data={orders?.data ?? []}
							emptyMessage="No orders match."
							onShow={setOpenOrder}
							pagination={{
								currentPage: orders?.meta.current_page ?? 1,
								lastPage: orders?.meta.last_page ?? 1,
								total: orders?.meta.total ?? 0,
								pageSize: perPage,
								onPageChange: setPage,
								onPageSizeChange: (size) => {
									setPerPage(size)
									setPage(1)
								},
							}}
						/>
					)}
				</div>
			</CardContent>

			<OrderDetailsSheet
				order={openOrder}
				onOpenChange={(open) => !open && setOpenOrder(null)}
			/>
		</Card>
	)
}
