import { useQuery } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import type { Paginated } from "@/queries/kitchens"
import type { Order } from "@/queries/orders"

export type CustomerDashboard = {
	ordersCount: number
	openOrdersCount: number
	totalSpent: number
	recentOrders: Order[]
}

/** The customer portal's overview: counts, spending and the latest orders. */
export function useCustomerDashboard() {
	return useQuery({
		queryKey: ["customer", "dashboard"],
		queryFn: () =>
			Axios.get<{ data: CustomerDashboard }>("api/customer/dashboard").then(
				(res) => res.data.data
			),
		refetchInterval: 60 * 1000,
	})
}

export type CustomerOrderParams = {
	/** "open", or a comma separated list of statuses. */
	status?: string
	page?: number
	perPage?: number
}

/** The orders the user placed while signed in, newest first. */
export function useCustomerOrders(params: CustomerOrderParams) {
	return useQuery({
		queryKey: ["customer", "orders", params],
		queryFn: () =>
			Axios.get<Paginated<Order>>("api/customer/orders", {
				params: {
					...params,
					status: params.status || undefined,
				},
			}).then((res) => res.data),
		placeholderData: (previous) => previous,
	})
}

/** The user's newest order, to fill in the checkout with the same details. */
export function useLastOrder(enabled: boolean) {
	return useQuery({
		queryKey: ["customer", "orders", "last"],
		queryFn: () =>
			Axios.get<Paginated<Order>>("api/customer/orders", {
				params: { perPage: 1 },
			}).then((res) => res.data.data[0] ?? null),
		enabled,
	})
}
