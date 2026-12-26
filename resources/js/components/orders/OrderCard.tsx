import {
	Clock,
	Home,
	MessageSquare,
	Phone,
	Store,
	UserRound,
} from "lucide-react"
import { kes } from "@/components/stores/amounts"
import OrderStatusBadge from "@/components/orders/OrderStatusBadge"
import ConfirmButton from "@/components/stores/ConfirmButton"
import { Badge } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import { Card, CardContent } from "@/components/ui/card"
import { Spinner } from "@/components/ui/spinner"
import toast from "@/lib/toast"
import { errorMessage } from "@/queries/stores"
import {
	PAYMENT_METHOD_LABELS,
	handlingLabel,
	orderActionLabel,
	orderDestination,
	orderTime,
	useUpdateOrder,
	type Order,
	type OrderStatus,
} from "@/queries/orders"

/** Clicks on the card's own controls (and their dialogs) don't open it. */
const keepClickInside = (event: { stopPropagation: () => void }) =>
	event.stopPropagation()

/**
 * One order on the board: who, where, what, who's handling it and the next
 * step. Clicking it opens the order with everything done to it.
 */
export default function OrderCard({
	order,
	showStore = false,
	onOpen,
}: {
	order: Order
	showStore?: boolean
	onOpen?: (order: Order) => void
}) {
	const updateOrder = useUpdateOrder()

	const moveTo = (status: OrderStatus) =>
		updateOrder.mutate(
			{ id: order.id, status },
			{
				onSuccess: (response) => toast.success(response.message),
				onError: (error) =>
					toast.error(`Couldn't update ${order.reference}`, {
						description: errorMessage(error, "Please try again."),
					}),
			}
		)

	const togglePaid = () =>
		updateOrder.mutate(
			{ id: order.id, paid: !order.isPaid },
			{
				onSuccess: (response) => toast.success(response.message),
				onError: (error) =>
					toast.error(`Couldn't update ${order.reference}`, {
						description: errorMessage(error, "Please try again."),
					}),
			}
		)

	const forward = order.nextStatuses.filter((status) => status !== "cancelled")
	const canCancel = order.nextStatuses.includes("cancelled")

	return (
		<Card
			className="cursor-pointer gap-0 overflow-hidden py-0 transition-colors hover:border-primary/40"
			role="button"
			tabIndex={0}
			aria-label={`Open ${order.reference}`}
			onClick={() => onOpen?.(order)}
			onKeyDown={(event) => {
				if (
					event.target === event.currentTarget &&
					(event.key === "Enter" || event.key === " ")
				) {
					event.preventDefault()
					onOpen?.(order)
				}
			}}>
			<CardContent className="space-y-3 p-4">
				<div className="flex items-start justify-between gap-2">
					<div>
						<p className="text-lg font-semibold">{order.reference}</p>
						<p className="flex items-center gap-1 text-xs text-muted-foreground">
							<Clock className="size-3" />
							{orderTime(order.createdAt)}
							{showStore && order.storeName && ` · ${order.storeName}`}
						</p>
					</div>
					<OrderStatusBadge
						status={order.status}
						fulfilment={order.fulfilment}
					/>
				</div>

				<div className="space-y-1 text-sm">
					<p className="font-medium">{order.customerName}</p>
					<p className="flex items-center gap-1 text-muted-foreground">
						{order.fulfilment === "pickup" ? (
							<Store className="size-3.5" />
						) : (
							<Home className="size-3.5" />
						)}
						{orderDestination(order)}
					</p>
					<a
						href={`tel:${order.customerPhone}`}
						onClick={keepClickInside}
						className="flex w-fit items-center gap-1 text-primary hover:underline">
						<Phone className="size-3.5" />
						{order.customerPhone}
					</a>
				</div>

				<ul className="space-y-1 rounded-lg bg-muted/50 p-3 text-sm">
					{order.items.map((item) => (
						<li
							key={item.id ?? item.name}
							className="flex justify-between gap-2">
							<span>
								<span className="font-semibold">{item.quantity}×</span>{" "}
								{item.name}
							</span>
							<span className="tabular-nums text-muted-foreground">
								{kes(item.subtotal)}
							</span>
						</li>
					))}
				</ul>

				{order.notes && (
					<p className="flex gap-1 rounded-lg border border-amber-500/30 bg-amber-500/5 p-2 text-sm">
						<MessageSquare className="mt-0.5 size-3.5 shrink-0 text-amber-600" />
						{order.notes}
					</p>
				)}

				<div className="flex items-center justify-between gap-2">
					<p className="font-semibold tabular-nums">{kes(order.total)}</p>
					<button
						type="button"
						onClick={(event) => {
							keepClickInside(event)
							togglePaid()
						}}
						disabled={updateOrder.isPending}
						title={order.isPaid ? "Mark not paid" : "Mark paid"}>
						<Badge variant={order.isPaid ? "default" : "outline"}>
							{PAYMENT_METHOD_LABELS[order.paymentMethod] ??
								order.paymentMethod}
							{order.isPaid ? " · Paid" : " · Not paid"}
						</Badge>
					</button>
				</div>

				{order.steps && (
					<p className="flex items-center gap-1 text-xs text-muted-foreground">
						<UserRound className="size-3 shrink-0" />
						{handlingLabel(order)}
					</p>
				)}

				{(forward.length > 0 || canCancel) && (
					// The cancel dialog renders in a portal but its clicks still
					// bubble through here in React, so stop them here too.
					<div
						className="flex gap-2"
						onClick={keepClickInside}
						onKeyDown={keepClickInside}>
						{canCancel && (
							<ConfirmButton
								title={`Cancel ${order.reference}?`}
								description={`${order.customerName} is emailed if they left an email. Call them on ${order.customerPhone} to explain.`}
								confirmText="Cancel order"
								variant="secondary"
								size="default"
								disabled={updateOrder.isPending}
								onConfirm={() => moveTo("cancelled")}>
								Cancel
							</ConfirmButton>
						)}
						{forward.map((status) => (
							<Button
								key={status}
								className="flex-1"
								disabled={updateOrder.isPending}
								onClick={() => moveTo(status)}>
								{orderActionLabel(status, order.fulfilment)}
								{updateOrder.isPending && <Spinner />}
							</Button>
						))}
					</div>
				)}
			</CardContent>
		</Card>
	)
}
