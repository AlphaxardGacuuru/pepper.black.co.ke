import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import type { MutationResponse, Paginated } from "@/queries/kitchens"

/** In the order an order moves through them (Order::STATUSES). */
export const ORDER_STATUSES = [
	"pending",
	"preparing",
	"out_for_delivery",
	"delivered",
	"cancelled",
] as const

export type OrderStatus = (typeof ORDER_STATUSES)[number]

/** Orders the kitchen still has to deal with, as board columns. */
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

export type Order = {
	id: string
	kitchenId: string
	kitchenName?: string | null
	number: number
	reference: string
	customerName: string
	customerPhone: string
	customerEmail: string | null
	houseNumber: string
	notes: string | null
	status: OrderStatus
	nextStatuses: OrderStatus[]
	paymentMethod: string
	isPaid: boolean
	paidAt: string | null
	subtotal: number
	deliveryFee: number
	total: number
	items: OrderItem[]
	createdAt: string
	updatedAt: string
}

export type OrderListParams = {
	kitchenId?: string
	/** "open", or a comma separated list of statuses. */
	status?: string
	search?: string
	date?: string
	page?: number
	perPage?: number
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
