import { useMutation, useQuery } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import type { OpeningHours } from "@/lib/opening-hours"
import type { MutationResponse } from "@/queries/kitchens"
import type { OrderItem, OrderStatus } from "@/queries/orders"

/** What customers see: menus and orders are open to anyone, placing an order needs an account. */
export type PublicMenuItem = {
	id: string
	name: string
	category: string | null
	/** Under the category, e.g. Rice under Main course. */
	subcategory: string | null
	description: string | null
	image: string | null
	imageCredit: { name: string; url: string } | null
	price: number
}

/** A kitchen in the list of every kitchen. */
export type ServiceFeeRule = { type: "flat" | "percentage"; value: number }

/** The service fee on dishes worth `subtotal`, as Order::serviceFeeFor() works it out. */
export function serviceFeeFor(rule: ServiceFeeRule | undefined, subtotal: number): number {
	if (!rule) {
		return 0
	}

	return rule.type === "percentage"
		? Math.round(subtotal * rule.value) / 100
		: rule.value
}

/** Brought to the customer's house, or collected from the kitchen. */
export type Fulfilment = "delivery" | "pickup"

export type PublicKitchenSummary = {
	id: string
	name: string
	location: string
	description: string | null
	deliveryFee: number
	offersDelivery: boolean
	offersPickup: boolean
	/** Taking orders and within today's hours. */
	isOpen: boolean
	opensAt: string | null
	itemsCount: number
}

export type PublicKitchen = {
	id: string
	name: string
	location: string
	phone: string
	description: string | null
	deliveryFee: number
	offersDelivery: boolean
	offersPickup: boolean
	/** The platform's, added to every order: flat (KES) or a percentage of the dishes. */
	serviceFee: ServiceFeeRule
	/** Taking orders and within today's hours. */
	isOpen: boolean
	opensAt: string | null
	openingHours: OpeningHours | null
	menuItems: PublicMenuItem[]
}

export type PublicOrder = {
	id: string
	reference: string
	status: OrderStatus
	customerName: string
	fulfilment: Fulfilment
	/** Delivery only. */
	houseNumber: string | null
	notes: string | null
	paymentMethod: string
	isPaid: boolean
	subtotal: number
	deliveryFee: number
	serviceFee: number
	total: number
	items: OrderItem[]
	/**
	 * When each status was reached and who moved it there (staff by first
	 * name). Missing from copies saved before it existed.
	 */
	steps?: Partial<Record<OrderStatus, { at: string; by: string | null }>>
	kitchen: { id: string; name: string; phone: string }
	createdAt: string
	updatedAt: string
}

/** The name and email come from the signed-in account; the phone from their profile when they leave it out. */
export type PlaceOrderPayload = {
	customerPhone?: string
	fulfilment: Fulfilment
	houseNumber: string
	notes: string
	paymentMethod: string
	items: { menuItemId: string; quantity: number }[]
	terms: boolean
}

/** Every kitchen, open ones first. */
export function usePublicKitchens(search: string) {
	return useQuery({
		queryKey: ["public", "kitchens", "list", search],
		queryFn: () =>
			Axios.get<{ data: PublicKitchenSummary[] }>("api/public/kitchens", {
				params: { search: search || undefined },
			}).then((res) => res.data.data),
		placeholderData: (previous) => previous,
	})
}

/** A kitchen by its id (or the slug older links carry). */
export function usePublicKitchen(id: string) {
	return useQuery({
		queryKey: ["public", "kitchens", id],
		queryFn: () =>
			Axios.get<{ data: PublicKitchen }>(`api/public/kitchens/${id}`).then(
				(res) => res.data.data
			),
		retry: false,
	})
}

export function usePlaceOrder(id: string) {
	return useMutation({
		mutationFn: (payload: PlaceOrderPayload) =>
			Axios.post<MutationResponse<PublicOrder>>(
				`api/public/kitchens/${id}/orders`,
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
