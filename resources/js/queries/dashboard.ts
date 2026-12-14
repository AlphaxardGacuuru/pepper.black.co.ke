import { useQuery } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import type { OrderStatus } from "@/queries/orders"

export type SalesDay = { date: string; orders: number; sales: number }

export type Dashboard = {
	kitchensCount: number
	ordersToday: number
	salesToday: number
	unpaidDelivered: number
	openOrders: Partial<Record<OrderStatus, number>>
	salesByDay: SalesDay[]
	topItems: { name: string; quantity: number; sales: number }[]
}

export function useDashboard(kitchenId: string | undefined) {
	return useQuery({
		queryKey: ["dashboard", kitchenId ?? "All"],
		queryFn: () =>
			Axios.get<{ data: Dashboard }>("api/dashboard", {
				params: { kitchenId },
			}).then((res) => res.data.data),
		refetchInterval: 60 * 1000,
	})
}

export type PlatformDashboard = {
	usersCount: number
	kitchensCount: number
	openKitchensCount: number
	ordersToday: number
	salesToday: number
	salesByDay: SalesDay[]
	newUsers: { id: string; name: string; email: string; createdAt: string }[]
}

export function usePlatformDashboard() {
	return useQuery({
		queryKey: ["dashboard", "platform"],
		queryFn: () =>
			Axios.get<{ data: PlatformDashboard }>("api/super/dashboard").then(
				(res) => res.data.data
			),
	})
}
