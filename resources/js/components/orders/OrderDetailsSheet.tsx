import {
	Ban,
	Banknote,
	ChefHat,
	CircleCheck,
	Hand,
	ShoppingBag,
	UserRound,
	type LucideIcon,
} from "lucide-react"
import { kes } from "@/components/stores/amounts"
import OrderStatusBadge from "@/components/orders/OrderStatusBadge"
import {
	Sheet,
	SheetContent,
	SheetDescription,
	SheetHeader,
	SheetTitle,
} from "@/components/ui/sheet"
import {
	PAYMENT_METHOD_LABELS,
	handlingLabel,
	minutesLabel,
	orderDestination,
	orderStepLabel,
	orderTime,
	type Order,
	type OrderStep,
} from "@/queries/orders"

const STEP_ICONS: Record<OrderStep["step"], LucideIcon> = {
	placed: ShoppingBag,
	picked: Hand,
	prepared: ChefHat,
	delivered: CircleCheck,
	cancelled: Ban,
	paid: Banknote,
}

/** "Jane (customer)", "John", or "Not recorded" for a deleted account. */
function stepBy(step: OrderStep): string {
	if (!step.by) {
		return "Not recorded"
	}

	return step.byCustomer ? `${step.by} (customer)` : step.by
}

/**
 * One order in full: who's handling it now, how long each stage took, and
 * who placed it, picked it up, prepared it, delivered it and marked it paid.
 */
export default function OrderDetailsSheet({
	order,
	onOpenChange,
}: {
	order: Order | null
	onOpenChange: (open: boolean) => void
}) {
	const durations = (
		[
			["Waited", order?.waitMinutes],
			["To prepare", order?.prepMinutes],
			[
				order?.fulfilment === "pickup" ? "To collect" : "To deliver",
				order?.deliveryMinutes,
			],
		] as [string, number | null | undefined][]
	).filter((entry): entry is [string, number] => typeof entry[1] === "number")

	return (
		<Sheet
			open={order !== null}
			onOpenChange={onOpenChange}>
			<SheetContent className="w-full overflow-y-auto sm:max-w-md">
				{order && (
					<>
						<SheetHeader className="pr-10">
							<div className="flex items-center gap-2">
								<SheetTitle className="text-lg">{order.reference}</SheetTitle>
								<OrderStatusBadge
									status={order.status}
									fulfilment={order.fulfilment}
								/>
							</div>
							<SheetDescription>
								Placed {orderTime(order.createdAt)}
								{order.storeName && ` · ${order.storeName}`}
							</SheetDescription>
							<p className="flex items-center gap-1 text-sm font-medium">
								<UserRound className="size-4 shrink-0 text-primary" />
								{handlingLabel(order)}
							</p>
						</SheetHeader>

						<div className="space-y-6 px-4 pb-6">
							<section className="space-y-1 text-sm">
								<p className="font-medium">{order.customerName}</p>
								<p className="text-muted-foreground">
									{orderDestination(order)} · {order.customerPhone}
								</p>
								{order.notes && (
									<p className="text-muted-foreground">“{order.notes}”</p>
								)}
							</section>

							<section className="space-y-1 rounded-lg bg-muted/50 p-3 text-sm">
								{order.items.map((item) => (
									<p
										key={item.id ?? item.name}
										className="flex justify-between gap-2">
										<span>
											<span className="font-semibold">{item.quantity}×</span>{" "}
											{item.name}
										</span>
										<span className="tabular-nums text-muted-foreground">
											{kes(item.subtotal)}
										</span>
									</p>
								))}
								<p className="flex justify-between gap-2 border-t pt-2 font-semibold">
									<span>
										Total ·{" "}
										{PAYMENT_METHOD_LABELS[order.paymentMethod] ??
											order.paymentMethod}
										{order.isPaid ? ", paid" : ", not paid"}
									</span>
									<span className="tabular-nums">{kes(order.total)}</span>
								</p>
							</section>

							{durations.length > 0 && (
								<section className="grid grid-cols-3 gap-2 text-center">
									{durations.map(([label, minutes]) => (
										<div
											key={label}
											className="rounded-lg border p-2">
											<p className="text-sm font-semibold tabular-nums">
												{minutesLabel(minutes)}
											</p>
											<p className="text-xs text-muted-foreground">{label}</p>
										</div>
									))}
								</section>
							)}

							<section className="space-y-3">
								<h3 className="text-sm font-semibold">Activity</h3>
								<ol className="relative space-y-4 border-l pl-5">
									{order.steps?.map((step) => {
										const Icon = STEP_ICONS[step.step]

										return (
											<li
												key={step.step}
												className="relative">
												<span className="absolute top-0.5 -left-[1.95rem] flex size-5 items-center justify-center rounded-full border bg-background">
													<Icon className="size-3 text-primary" />
												</span>
												<p className="text-sm font-medium">
													{orderStepLabel(step, order.fulfilment)}
												</p>
												<p className="flex items-center gap-1 text-xs text-muted-foreground">
													<UserRound className="size-3" />
													{stepBy(step)} · {orderTime(step.at)}
												</p>
											</li>
										)
									})}
								</ol>
							</section>
						</div>
					</>
				)}
			</SheetContent>
		</Sheet>
	)
}
