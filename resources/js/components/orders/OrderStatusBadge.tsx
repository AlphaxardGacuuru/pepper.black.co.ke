import { Badge } from "@/components/ui/badge"
import { cn } from "@/lib/utils"
import { orderStatusLabel, type Fulfilment, type OrderStatus } from "@/queries/orders"

const STATUS_CLASSES: Record<OrderStatus, string> = {
	pending: "bg-sky-500/10 text-sky-700 dark:text-sky-400",
	preparing: "bg-amber-500/10 text-amber-700 dark:text-amber-400",
	out_for_delivery: "bg-violet-500/10 text-violet-700 dark:text-violet-400",
	delivered: "bg-emerald-500/10 text-emerald-700 dark:text-emerald-400",
	cancelled: "bg-red-500/10 text-red-700 dark:text-red-400",
}

export default function OrderStatusBadge({
	status,
	fulfilment,
	className,
}: {
	status: OrderStatus
	/** Pickup orders name their last steps for collecting. */
	fulfilment?: Fulfilment
	className?: string
}) {
	return (
		<Badge
			variant="outline"
			className={cn("border-transparent", STATUS_CLASSES[status], className)}>
			{orderStatusLabel(status, fulfilment)}
		</Badge>
	)
}
