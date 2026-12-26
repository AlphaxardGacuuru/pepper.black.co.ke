import { Check, Phone, UserRound, XCircle } from "lucide-react"
import { kes } from "@/components/stores/amounts"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { Head } from "@/lib/spa"
import { cn } from "@/lib/utils"
import {
	PAYMENT_METHOD_LABELS,
	orderTime,
	type OrderStatus,
} from "@/queries/orders"
import { usePublicOrder, type PublicOrder } from "@/queries/public"

const STEPS: { status: OrderStatus; label: string; detail: string }[] = [
	{
		status: "pending",
		label: "Order placed",
		detail: "Waiting for the store",
	},
	{
		status: "preparing",
		label: "Preparing",
		detail: "Your food is being made",
	},
	{
		status: "out_for_delivery",
		label: "On the way",
		detail: "Heading to your door",
	},
	{ status: "delivered", label: "Delivered", detail: "Enjoy your meal!" },
]

/** A pickup order moves through the same statuses, named for collecting it. */
const PICKUP_STEPS = STEPS.map((step) =>
	step.status === "out_for_delivery"
		? {
				...step,
				label: "Ready to collect",
				detail: "Collect it from the store",
			}
		: step.status === "delivered"
			? { ...step, label: "Collected" }
			: step
)

/** "Wanjiru · 12:30 pm" under a status that's been reached. */
function StepBy({
	step,
}: {
	step: NonNullable<PublicOrder["steps"]>[OrderStatus]
}) {
	if (!step) {
		return null
	}

	return (
		<p className="flex items-center gap-1 text-xs text-muted-foreground">
			<UserRound className="size-3" />
			{step.by ?? "Not recorded"} · {orderTime(step.at)}
		</p>
	)
}

/** Where the customer follows their order. Refreshes until it's delivered. */
export default function OrderTrackingPage({ id }: { id: string }) {
	const { data: order, isLoading, isError } = usePublicOrder(id)

	if (isError) {
		return (
			<Card>
				<CardContent className="py-12 text-center text-muted-foreground">
					We couldn't find this order. Check the link you were sent.
				</CardContent>
			</Card>
		)
	}

	if (isLoading || !order) {
		return (
			<div className="space-y-4">
				<Skeleton className="h-48 w-full rounded-xl" />
				<Skeleton className="h-40 w-full rounded-xl" />
			</div>
		)
	}

	const isPickup = order.fulfilment === "pickup"
	const steps = isPickup ? PICKUP_STEPS : STEPS
	const currentStep = steps.findIndex((step) => step.status === order.status)
	const isCancelled = order.status === "cancelled"

	return (
		<>
			<Head title={`Order ${order.reference}`} />

			<div className="space-y-6">
				<div className="space-y-1">
					<p className="text-sm text-muted-foreground">{order.store.name}</p>
					<h1 className="text-2xl font-bold">Order {order.reference}</h1>
					<p className="text-sm text-muted-foreground">
						{isPickup
							? `For ${order.customerName}, to collect`
							: `For ${order.customerName}, house ${order.houseNumber}`}
					</p>
				</div>

				{/* Progress Start */}
				<Card>
					<CardContent>
						{isCancelled ? (
							<div className="flex items-start gap-3">
								<XCircle className="size-6 shrink-0 text-destructive" />
								<div>
									<p className="font-semibold">Order cancelled</p>
									<p className="text-sm text-muted-foreground">
										{order.store.name} couldn't take this order. Call them if
										you have questions.
									</p>
									<StepBy step={order.steps?.cancelled} />
								</div>
							</div>
						) : (
							<ol
								className="space-y-4"
								aria-label="Order progress">
								{steps.map((step, index) => {
									const isDone = index < currentStep
									const isCurrent = index === currentStep

									return (
										<li
											key={step.status}
											className="flex items-start gap-3"
											aria-current={isCurrent ? "step" : undefined}>
											<span
												className={cn(
													"flex size-7 shrink-0 items-center justify-center rounded-full border-2 text-xs font-semibold",
													isDone &&
														"border-primary bg-primary text-primary-foreground",
													isCurrent && "border-primary text-primary",
													!isDone &&
														!isCurrent &&
														"border-muted text-muted-foreground"
												)}>
												{isDone ? <Check className="size-4" /> : index + 1}
											</span>
											<div>
												<p
													className={cn(
														"font-medium",
														!isDone && !isCurrent && "text-muted-foreground"
													)}>
													{step.label}
												</p>
												{isCurrent && (
													<p className="text-sm text-muted-foreground">
														{step.detail}
													</p>
												)}
												<StepBy step={order.steps?.[step.status]} />
											</div>
										</li>
									)
								})}
							</ol>
						)}
					</CardContent>
				</Card>
				{/* Progress End */}

				{/* Summary Start */}
				<Card>
					<CardHeader>
						<CardTitle>Your order</CardTitle>
					</CardHeader>
					<CardContent className="space-y-3">
						<ul className="space-y-1 text-sm">
							{order.items.map((item, index) => (
								<li
									key={`${item.name}-${index}`}
									className="flex justify-between gap-2">
									<span>
										{item.quantity}× {item.name}
									</span>
									<span className="tabular-nums">{kes(item.subtotal)}</span>
								</li>
							))}
							{order.deliveryFee > 0 && (
								<li className="flex justify-between gap-2 text-muted-foreground">
									<span>Delivery fee</span>
									<span className="tabular-nums">{kes(order.deliveryFee)}</span>
								</li>
							)}
							{order.serviceFee > 0 && (
								<li className="flex justify-between gap-2 text-muted-foreground">
									<span>Service fee</span>
									<span className="tabular-nums">{kes(order.serviceFee)}</span>
								</li>
							)}
							<li className="flex justify-between gap-2 border-t pt-2 font-semibold">
								<span>Total</span>
								<span className="tabular-nums">{kes(order.total)}</span>
							</li>
						</ul>
						<p className="text-sm text-muted-foreground">
							{order.isPaid
								? "Paid. Thank you!"
								: `Pay ${PAYMENT_METHOD_LABELS[order.paymentMethod] ?? order.paymentMethod} ${isPickup ? "when you collect it" : "on delivery"}.`}
						</p>
						{order.notes && (
							<p className="text-sm">
								<span className="text-muted-foreground">Notes:</span>{" "}
								{order.notes}
							</p>
						)}
					</CardContent>
				</Card>
				{/* Summary End */}

				<div className="flex flex-wrap items-center justify-between gap-2">
					<a
						href={`tel:${order.store.phone}`}
						className="inline-flex h-9 items-center gap-2 rounded-md border px-4 text-sm font-medium hover:bg-accent">
						<Phone className="size-4" />
						Call {order.store.name}
					</a>
					<Link
						href={`/customer/stores/${order.store.id}`}
						variant="outline"
						text="Order again"
					/>
				</div>
			</div>
		</>
	)
}
