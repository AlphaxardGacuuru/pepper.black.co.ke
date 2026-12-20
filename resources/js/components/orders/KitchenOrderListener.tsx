import { useEcho } from "@laravel/echo-react"

type OrderCreatedPayload = {
	id: string
	reference: string
	customerName: string
	fulfilment: "delivery" | "pickup"
	houseNumber: string | null
	total: number
}

/** Listens on one kitchen's private channel (one per kitchen, since hooks
 *  can't be called in a loop). */
export default function KitchenOrderListener({
	kitchenId,
	onCreated,
	onUpdated,
}: {
	kitchenId: string
	onCreated: (payload: OrderCreatedPayload) => void
	onUpdated: () => void
}) {
	useEcho<OrderCreatedPayload>(
		`kitchen.${kitchenId}`,
		".order.created",
		onCreated,
		[onCreated]
	)

	useEcho(`kitchen.${kitchenId}`, ".order.updated", onUpdated, [onUpdated])

	return null
}
