import { useCallback, useState } from "react"
import { useQueryClient } from "@tanstack/react-query"
import { ClipboardList } from "lucide-react"
import KitchenOrderListener from "@/components/orders/KitchenOrderListener"
import OrderCard from "@/components/orders/OrderCard"
import OrderDetailsSheet from "@/components/orders/OrderDetailsSheet"
import { Skeleton } from "@/components/ui/skeleton"
import { playChime } from "@/lib/chime"
import toast from "@/lib/toast"
import { useKitchenOptions } from "@/queries/kitchens"
import {
	OPEN_STATUSES,
	ORDER_STATUS_LABELS,
	orderDestination,
	today,
	useOrders,
	type Order,
	type OrderStatus,
} from "@/queries/orders"

/** The open stages, then what's been delivered today. */
const COLUMNS: OrderStatus[] = [...OPEN_STATUSES, "delivered"]

const COLUMN_LABELS: Partial<Record<OrderStatus, string>> = {
	delivered: "Delivered today",
}

/**
 * The live queue: new, preparing and on-the-way orders in columns, and
 * today's delivered ones. New orders arrive over the kitchen's channel with
 * a chime; the lists also refresh every 30 seconds in case the connection
 * drops. Clicking an order shows who did what to it.
 */
export default function OrderBoard({ kitchenId }: { kitchenId?: string }) {
	const queryClient = useQueryClient()
	const { data: kitchens = [] } = useKitchenOptions()
	const { data: orders, isLoading } = useOrders(
		{ kitchenId, status: "open", perPage: 100 },
		{ refetchInterval: 30 * 1000 }
	)
	const { data: delivered, isLoading: isLoadingDelivered } = useOrders(
		{ kitchenId, deliveredOn: today(), perPage: 100 },
		{ refetchInterval: 30 * 1000 }
	)
	const [openOrderId, setOpenOrderId] = useState<string | null>(null)

	const allOrders = [...(orders?.data ?? []), ...(delivered?.data ?? [])]
	// Looked up each render so the sheet follows the order as it moves.
	const openOrder = allOrders.find((order) => order.id === openOrderId) ?? null

	const refresh = useCallback(() => {
		queryClient.invalidateQueries({ queryKey: ["orders"] })
		queryClient.invalidateQueries({ queryKey: ["dashboard"] })
	}, [queryClient])

	const onCreated = useCallback(
		(order: {
			reference: string
			customerName: string
			fulfilment: "delivery" | "pickup"
			houseNumber: string | null
		}) => {
			playChime()
			toast.success(`New order ${order.reference}`, {
				description: `${order.customerName}, ${orderDestination(order).toLowerCase()}`,
			})
			refresh()
		},
		[refresh]
	)

	const listenTo = kitchenId
		? kitchens.filter((kitchen) => kitchen.id === kitchenId)
		: kitchens

	return (
		<>
			{listenTo.map((kitchen) => (
				<KitchenOrderListener
					key={kitchen.id}
					kitchenId={kitchen.id}
					onCreated={onCreated}
					onUpdated={refresh}
				/>
			))}

			{isLoading || isLoadingDelivered ? (
				<div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
					{COLUMNS.map((status) => (
						<Skeleton
							key={status}
							className="h-80 rounded-xl"
						/>
					))}
				</div>
			) : (
				<div className="grid items-start gap-4 md:grid-cols-2 xl:grid-cols-4">
					{COLUMNS.map((status) => {
						const column =
							status === "delivered"
								? // Newest first: the one just handed over.
									(delivered?.data ?? [])
								: (orders?.data ?? [])
										.filter((order) => order.status === status)
										// Oldest first: that's the next one to deal with.
										.reverse()

						return (
							<section
								key={status}
								className="space-y-3 rounded-xl bg-muted/30 p-3">
								<h2 className="flex items-center justify-between text-sm font-semibold">
									{COLUMN_LABELS[status] ?? ORDER_STATUS_LABELS[status]}
									<span className="rounded-full bg-background px-2 py-0.5 text-xs tabular-nums">
										{column.length}
									</span>
								</h2>
								{column.length === 0 ? (
									<p className="flex flex-col items-center gap-2 py-8 text-center text-sm text-muted-foreground">
										<ClipboardList className="size-6" />
										Nothing here
									</p>
								) : (
									column.map((order) => (
										<OrderCard
											key={order.id}
											order={order}
											showKitchen={!kitchenId && kitchens.length > 1}
											onOpen={(order: Order) => setOpenOrderId(order.id)}
										/>
									))
								)}
							</section>
						)
					})}
				</div>
			)}

			<OrderDetailsSheet
				order={openOrder}
				onOpenChange={(open) => !open && setOpenOrderId(null)}
			/>
		</>
	)
}
