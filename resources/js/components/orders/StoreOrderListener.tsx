import { useEcho } from "@laravel/echo-react"

type OrderCreatedPayload = {
	id: string
	reference: string
	customerName: string
	fulfilment: "delivery" | "pickup"
	houseNumber: string | null
	total: number
}

/** Listens on one store's private channel (one per store, since hooks
 *  can't be called in a loop). */
export default function StoreOrderListener({
	storeId,
	onCreated,
	onUpdated,
}: {
	storeId: string
	onCreated: (payload: OrderCreatedPayload) => void
	onUpdated: () => void
}) {
	useEcho<OrderCreatedPayload>(
		`store.${storeId}`,
		".order.created",
		onCreated,
		[onCreated]
	)

	useEcho(`store.${storeId}`, ".order.updated", onUpdated, [onUpdated])

	return null
}
