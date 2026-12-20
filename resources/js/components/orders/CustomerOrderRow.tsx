import { ChevronRight } from "lucide-react"
import { kes } from "@/components/kitchens/amounts"
import OrderStatusBadge from "@/components/orders/OrderStatusBadge"
import { Link } from "@/components/ui/link"
import { orderTime, type Order } from "@/queries/orders"

/** One of the customer's orders, linking to its live tracking page. */
export default function CustomerOrderRow({ order }: { order: Order }) {
	return (
		<Link
			variant="unstyled"
			href={`/customer/orders/${order.id}`}
			className="flex items-center gap-3 rounded-lg px-3 py-3 transition-colors hover:bg-muted/50">
			<div className="min-w-0 flex-1 space-y-1">
				<div className="flex flex-wrap items-center gap-2">
					<p className="font-medium">{order.kitchenName}</p>
					<span className="text-xs text-muted-foreground">
						{order.reference} · {orderTime(order.createdAt)}
					</span>
				</div>
				<p className="truncate text-sm text-muted-foreground">
					{order.items
						.map((item) => `${item.quantity}× ${item.name}`)
						.join(", ")}
				</p>
			</div>
			<div className="flex shrink-0 flex-col items-end gap-1">
				<span className="text-sm font-semibold tabular-nums">
					{kes(order.total)}
				</span>
				<OrderStatusBadge
					status={order.status}
					fulfilment={order.fulfilment}
				/>
			</div>
			<ChevronRight className="size-4 shrink-0 text-muted-foreground" />
		</Link>
	)
}
