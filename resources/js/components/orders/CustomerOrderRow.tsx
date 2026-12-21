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
			className="flex items-center gap-3 rounded-lg px-2 py-2.5 transition-colors hover:bg-muted/50">
			<div className="min-w-0 flex-1 space-y-0.5">
				{order.items.map((item, index) => (
					<div
						key={item.id ?? item.name}
						className="flex items-baseline justify-between gap-3">
						<p className="truncate font-medium">
							{item.quantity}× {item.name}
						</p>
						{/* The order's total sits beside its first item. */}
						{index === 0 && (
							<span className="shrink-0 text-sm font-semibold tabular-nums">
								{kes(order.total)}
							</span>
						)}
					</div>
				))}
				<p className="truncate text-sm text-muted-foreground">
					{order.kitchenName}
				</p>
				<div className="flex items-center justify-between gap-3">
					<p className="truncate text-xs text-muted-foreground">
						{order.reference} · {orderTime(order.createdAt)}
					</p>
					<OrderStatusBadge
						status={order.status}
						fulfilment={order.fulfilment}
					/>
				</div>
			</div>
			<ChevronRight className="size-4 shrink-0 text-muted-foreground" />
		</Link>
	)
}
