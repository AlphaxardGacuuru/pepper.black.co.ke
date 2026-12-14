import { useCallback } from "react"
import { useQueryClient } from "@tanstack/react-query"
import { ClipboardList } from "lucide-react"
import KitchenOrderListener from "@/components/orders/KitchenOrderListener"
import OrderCard from "@/components/orders/OrderCard"
import { Skeleton } from "@/components/ui/skeleton"
import { playChime } from "@/lib/chime"
import toast from "@/lib/toast"
import { useKitchenOptions } from "@/queries/kitchens"
import {
	OPEN_STATUSES,
	ORDER_STATUS_LABELS,
	useOrders,
} from "@/queries/orders"

/**
 * The live queue: new, preparing and on-the-way orders in columns. New
 * orders arrive over the kitchen's channel with a chime; the list also
 * refreshes every 30 seconds in case the connection drops.
 */
export default function OrderBoard({ kitchenId }: { kitchenId?: string }) {
	const queryClient = useQueryClient()
	const { data: kitchens = [] } = useKitchenOptions()
	const { data: orders, isLoading } = useOrders(
		{ kitchenId, status: "open", perPage: 100 },
		{ refetchInterval: 30 * 1000 }
	)

	const refresh = useCallback(() => {
		queryClient.invalidateQueries({ queryKey: ["orders"] })
		queryClient.invalidateQueries({ queryKey: ["dashboard"] })
	}, [queryClient])

	const onCreated = useCallback(
		(order: { reference: string; customerName: string; houseNumber: string }) => {
			playChime()
			toast.success(`New order ${order.reference}`, {
				description: `${order.customerName}, house ${order.houseNumber}`,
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

			{isLoading ? (
				<div className="grid gap-4 lg:grid-cols-3">
					{OPEN_STATUSES.map((status) => (
						<Skeleton
							key={status}
							className="h-80 rounded-xl"
						/>
					))}
				</div>
			) : (
				<div className="grid gap-4 lg:grid-cols-3">
					{OPEN_STATUSES.map((status) => {
						const column = (orders?.data ?? [])
							.filter((order) => order.status === status)
							// Oldest first: that's the next one to deal with.
							.reverse()

						return (
							<section
								key={status}
								className="space-y-3 rounded-xl bg-muted/30 p-3">
								<h2 className="flex items-center justify-between text-sm font-semibold">
									{ORDER_STATUS_LABELS[status]}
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
										/>
									))
								)}
							</section>
						)
					})}
				</div>
			)}
		</>
	)
}
