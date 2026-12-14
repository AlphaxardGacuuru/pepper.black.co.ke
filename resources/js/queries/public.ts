import { useMutation, useQuery } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import type { MutationResponse } from "@/queries/kitchens"
import type { OrderItem, OrderStatus } from "@/queries/orders"

/** What customers see: no account, no login. */
export type PublicMenuItem = {
	id: string
	name: string
	category: string | null
	description: string | null
	price: number
}

export type PublicKitchen = {
	name: string
	slug: string
	location: string
	phone: string
	description: string | null
	deliveryFee: number
	isOpen: boolean
	menuItems: PublicMenuItem[]
}

export type PublicOrder = {
	id: string
	reference: string
	status: OrderStatus
	customerName: string
	houseNumber: string
	notes: string | null
	paymentMethod: string
	isPaid: boolean
	subtotal: number
	deliveryFee: number
	total: number
	items: OrderItem[]
	kitchen: { name: string; slug: string; phone: string }
	createdAt: string
	updatedAt: string
}

export type PlaceOrderPayload = {
	customerName: string
	customerPhone: string
	customerEmail: string
	houseNumber: string
	notes: string
	paymentMethod: string
	items: { menuItemId: string; quantity: number }[]
	terms: boolean
}

export function usePublicKitchen(slug: string) {
	return useQuery({
		queryKey: ["public", "kitchens", slug],
		queryFn: () =>
			Axios.get<{ data: PublicKitchen }>(`api/public/kitchens/${slug}`).then(
				(res) => res.data.data
			),
		retry: false,
	})
}

export function usePlaceOrder(slug: string) {
	return useMutation({
		mutationFn: (payload: PlaceOrderPayload) =>
			Axios.post<MutationResponse<PublicOrder>>(
				`api/public/kitchens/${slug}/orders`,
				payload
			).then((res) => res.data),
	})
}

/** Follows the order until it's delivered or cancelled. */
export function usePublicOrder(id: string) {
	return useQuery({
		queryKey: ["public", "orders", id],
		queryFn: () =>
			Axios.get<{ data: PublicOrder }>(`api/public/orders/${id}`).then(
				(res) => res.data.data
			),
		retry: false,
		refetchInterval: (query) =>
			["delivered", "cancelled"].includes(query.state.data?.status ?? "")
				? false
				: 15 * 1000,
	})
}

/** Where a browser keeps the customer's details for their next order. */
export const CUSTOMER_STORAGE_KEY = "pepperCustomer"
