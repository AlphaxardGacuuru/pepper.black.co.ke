import { Banknote, ClipboardList, ShoppingBag } from "lucide-react"
import CustomerOrderRow from "@/components/orders/CustomerOrderRow"
import SuperStatCard from "@/components/super/SuperStatCard"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { useCustomerDashboard } from "@/queries/customer"

/** The customer's orders at a glance: what's on its way and what they've spent. */
export default function CustomerDashboardPage() {
	const { data: dashboard, isLoading } = useCustomerDashboard()

	return (
		<div className="space-y-6">
			<div className="grid grid-cols-2 gap-4 lg:grid-cols-3">
				<SuperStatCard
					label="Orders placed"
					value={dashboard?.ordersCount}
					icon={ShoppingBag}
					loading={isLoading}
				/>
				<SuperStatCard
					label="On their way"
					value={dashboard?.openOrdersCount}
					icon={ClipboardList}
					loading={isLoading}
				/>
				<SuperStatCard
					label="Total spent"
					value={dashboard?.totalSpent}
					prefix="KES"
					icon={Banknote}
					loading={isLoading}
				/>
			</div>

			<Card>
				<CardHeader>
					<div className="flex items-center justify-between gap-2">
						<CardTitle>Recent orders</CardTitle>
						<Link
							href="/customer/orders"
							variant="outline"
							size="sm"
							text="All orders"
						/>
					</div>
				</CardHeader>
				<CardContent>
					{isLoading ? (
						<div className="space-y-2">
							{Array.from({ length: 3 }).map((_, index) => (
								<Skeleton
									key={index}
									className="h-16 w-full"
								/>
							))}
						</div>
					) : dashboard?.recentOrders.length ? (
						<div className="divide-y">
							{dashboard.recentOrders.map((order) => (
								<CustomerOrderRow
									key={order.id}
									order={order}
								/>
							))}
						</div>
					) : (
						<p className="py-6 text-center text-sm text-muted-foreground">
							No orders yet. Orders you place from a kiosk's menu while signed
							in show up here.
						</p>
					)}
				</CardContent>
			</Card>
		</div>
	)
}

CustomerDashboardPage.layout = {
	breadcrumbs: [{ title: "Dashboard", href: "/customer/dashboard" }],
}
