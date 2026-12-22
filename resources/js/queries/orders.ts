import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import type { MutationResponse, Paginated } from "@/queries/stores"

/** In the order an order moves through them (Order::STATUSES). */
export const ORDER_STATUSES = [
	"pending",
	"preparing",
	"out_for_delivery",
	"delivered",
	"cancelled",
] as const

export type OrderStatus = (typeof ORDER_STATUSES)[number]

/** Orders the store still has to deal with, as board columns. */
export const OPEN_STATUSES: OrderStatus[] = [
	"pending",
	"preparing",
	"out_for_delivery",
]

export const ORDER_STATUS_LABELS: Record<OrderStatus, string> = {
	pending: "New",
	preparing: "Preparing",
	out_for_delivery: "On the way",
	delivered: "Delivered",
	cancelled: "Cancelled",
}

/** What the button that moves an order to each status says. */
export const ORDER_ACTION_LABELS: Record<OrderStatus, string> = {
	pending: "Back to new",
	preparing: "Start preparing",
	out_for_delivery: "Send out",
	delivered: "Delivered",
	cancelled: "Cancel",
}

/** A pickup order moves through the same statuses, named for collecting it. */
const PICKUP_STATUS_LABELS: Partial<Record<OrderStatus, string>> = {
	out_for_delivery: "Ready to collect",
	delivered: "Collected",
}

const PICKUP_ACTION_LABELS: Partial<Record<OrderStatus, string>> = {
	out_for_delivery: "Ready to collect",
	delivered: "Collected",
}

export type Fulfilment = "delivery" | "pickup"

export function orderStatusLabel(
	status: OrderStatus,
	fulfilment?: Fulfilment
): string {
	return (
		(fulfilment === "pickup" && PICKUP_STATUS_LABELS[status]) ||
		ORDER_STATUS_LABELS[status]
	)
}

export function orderActionLabel(
	status: OrderStatus,
	fulfilment?: Fulfilment
): string {
	return (
		(fulfilment === "pickup" && PICKUP_ACTION_LABELS[status]) ||
		ORDER_ACTION_LABELS[status]
	)
}

/** Where the order goes: "House C12", or "Pickup" when the customer collects it. */
export function orderDestination(order: {
	fulfilment?: Fulfilment
	houseNumber: string | null
}): string {
	return order.fulfilment === "pickup" ? "Pickup" : `House ${order.houseNumber}`
}

export const PAYMENT_METHOD_LABELS: Record<string, string> = {
	cash: "Cash",
	mpesa: "M-Pesa",
}

export type OrderItem = {
	id?: string
	menuItemId?: string | null
	name: string
	price: number
	quantity: number
	subtotal: number
}

/** A step an order has been through (OrderResource::steps()). */
export type OrderStep = {
	step: "placed" | "picked" | "prepared" | "delivered" | "cancelled" | "paid"
	at: string
	/** Null when nobody was recorded (a deleted account). */
	by: string | null
	/** Done by the customer who placed the order. */
	byCustomer: boolean
}

/** What a step was: "Placed the order", "Picked up", "Prepared, sent out"... */
export function orderStepLabel(
	step: OrderStep,
	fulfilment?: Fulfilment
): string {
	const pickup = fulfilment === "pickup"

	return {
		placed: "Placed the order",
		picked: "Picked up, started preparing",
		prepared: pickup ? "Prepared, ready to collect" : "Prepared, sent out",
		delivered: pickup ? "Collected" : "Delivered",
		cancelled: "Cancelled",
		paid: "Marked paid",
	}[step.step]
}

/**
 * Who has the order now: "Being prepared by John", "Delivered by Mary", or
 * "Waiting to be picked up" for a new order.
 */
export function handlingLabel(
	order: Pick<Order, "status" | "fulfilment" | "handledBy">
): string {
	const pickup = order.fulfilment === "pickup"
	const by = order.handledBy ?? "someone not recorded"

	return {
		pending: "Waiting to be picked up",
		preparing: `Being prepared by ${by}`,
		out_for_delivery: pickup
			? `Ready to collect, set out by ${by}`
			: `Being delivered by ${by}`,
		delivered: pickup ? `Handed over by ${by}` : `Delivered by ${by}`,
		cancelled: `Cancelled by ${by}`,
	}[order.status]
}

/** 75 as "1 h 15 min". */
export function minutesLabel(minutes: number): string {
	const hours = Math.floor(minutes / 60)

	return hours > 0 ? `${hours} h ${minutes % 60} min` : `${minutes} min`
}

export type Order = {
	id: string
	storeId: string
	storeName?: string | null
	number: number
	reference: string
	customerName: string
	customerPhone: string
	customerEmail: string | null
	fulfilment: Fulfilment
	/** Delivery only. */
	houseNumber: string | null
	notes: string | null
	status: OrderStatus
	nextStatuses: OrderStatus[]
	paymentMethod: string
	isPaid: boolean
	paidAt: string | null
	subtotal: number
	deliveryFee: number
	serviceFee: number
	total: number
	items: OrderItem[]
	/** Store view only: who's handling the current status. */
	handledBy?: string | null
	/** Store view only: the steps so far, oldest first. */
	steps?: OrderStep[]
	/** New until picked up, picked up until prepared, prepared until delivered. */
	waitMinutes?: number | null
	prepMinutes?: number | null
	deliveryMinutes?: number | null
	createdAt: string
	updatedAt: string
}

export type OrderListParams = {
	storeId?: string
	/** "open", or a comma separated list of statuses. */
	status?: string
	search?: string
	date?: string
	/** Delivered (or collected) on this day, Y-m-d. */
	deliveredOn?: string
	page?: number
	perPage?: number
}

/** Today as Y-m-d in the browser's timezone. */
export function today(): string {
	const now = new Date()

	return [
		now.getFullYear(),
		String(now.getMonth() + 1).padStart(2, "0"),
		String(now.getDate()).padStart(2, "0"),
	].join("-")
}

export function useOrders(
	params: OrderListParams,
	options: { refetchInterval?: number } = {}
) {
	return useQuery({
		queryKey: ["orders", "list", params],
		queryFn: () =>
			Axios.get<Paginated<Order>>("api/orders", {
				params: {
					...params,
					search: params.search || undefined,
					status: params.status || undefined,
					date: params.date || undefined,
				},
			}).then((res) => res.data),
		placeholderData: (previous) => previous,
		...options,
	})
}

export type OrderUpdate =
	| { id: string; status: OrderStatus }
	| { id: string; paid: boolean; paymentMethod?: string }

export function useUpdateOrder() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: ({ id, ...payload }: OrderUpdate) =>
			Axios.put<MutationResponse<Order>>(`api/orders/${id}`, payload).then(
				(res) => res.data
			),
		onSuccess: () => {
			queryClient.invalidateQueries({ queryKey: ["orders"] })
			queryClient.invalidateQueries({ queryKey: ["dashboard"] })
		},
	})
}

/** "2026-12-13 14:05:00" as "2:05 PM", or "13 Dec, 2:05 PM" on other days. */
export function orderTime(value: string): string {
	const date = new Date(value.replace(" ", "T"))
	const isToday = date.toDateString() === new Date().toDateString()

	return date.toLocaleString("en-KE", {
		...(isToday ? {} : { day: "numeric", month: "short" }),
		hour: "numeric",
		minute: "2-digit",
	})
}
