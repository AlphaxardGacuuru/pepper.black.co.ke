import {
	AlertCircle,
	Banknote,
	ClipboardList,
	Plus,
	ShoppingBag,
	Store,
} from "lucide-react"
import SalesBar from "@/components/dashboard/SalesBar"
import { kes } from "@/components/kitchens/amounts"
import SuperStatCard from "@/components/super/SuperStatCard"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { useApp } from "@/contexts/AppContext"
import { useDashboard } from "@/queries/dashboard"
import { kitchenFilter } from "@/queries/kitchens"
import { OPEN_STATUSES, ORDER_STATUS_LABELS } from "@/queries/orders"

/** Today at a glance: orders, sales, what's waiting and what sells. */
export default function DashboardPage() {
	const { selectedKitchenId } = useApp()
	const { data: dashboard, isLoading } = useDashboard(
		kitchenFilter(selectedKitchenId)
	)

	if (!isLoading && dashboard?.kitchensCount === 0) {
		return (
			<Card>
				<CardContent className="space-y-4 py-12 text-center">
					<Store className="mx-auto size-12 text-primary" />
					<div className="space-y-1">
						<p className="text-lg font-semibold">Welcome to Black Pepper</p>
						<p className="mx-auto max-w-md text-sm text-muted-foreground">
							Add your kitchen and its menu. You'll get a link to share with
							your neighbours, and their orders show up here.
						</p>
					</div>
					<Link
						href="/admin/kitchens/create"
						variant="solid"
						icon={<Plus className="size-4" />}
						text="Add your kitchen"
					/>
				</CardContent>
			</Card>
		)
	}

	const openCount = OPEN_STATUSES.reduce(
		(total, status) => total + (dashboard?.openOrders[status] ?? 0),
		0
	)

	return (
		<div className="space-y-6">
			<div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
				<SuperStatCard
					label="Orders today"
					value={dashboard?.ordersToday}
					icon={ShoppingBag}
					loading={isLoading}
				/>
				<SuperStatCard
					label="Sales today"
					value={dashboard?.salesToday}
					prefix="KES"
					icon={Banknote}
					tone="success"
					loading={isLoading}
				/>
				<SuperStatCard
					label="Open orders"
					value={openCount}
					icon={ClipboardList}
					tone="info"
					loading={isLoading}
				/>
				<SuperStatCard
					label="Delivered, not paid"
					value={dashboard?.unpaidDelivered}
					prefix="KES"
					icon={AlertCircle}
					tone="warning"
					loading={isLoading}
				/>
			</div>

			<div className="grid gap-6 lg:grid-cols-3">
				<Card className="lg:col-span-2">
					<CardHeader>
						<CardTitle>Sales, last 7 days</CardTitle>
					</CardHeader>
					<CardContent>
						{isLoading || !dashboard ? (
							<Skeleton className="h-64 w-full" />
						) : (
							<SalesBar days={dashboard.salesByDay} />
						)}
					</CardContent>
				</Card>

				<Card>
					<CardHeader>
						<div className="flex items-center justify-between gap-2">
							<CardTitle>Waiting on you</CardTitle>
							<Link
								href="/admin/orders"
								variant="outline"
								size="sm"
								text="Open orders"
							/>
						</div>
					</CardHeader>
					<CardContent className="space-y-2">
						{OPEN_STATUSES.map((status) => (
							<div
								key={status}
								className="flex items-center justify-between rounded-lg bg-muted/50 px-3 py-2 text-sm">
								<span>{ORDER_STATUS_LABELS[status]}</span>
								<span className="font-semibold tabular-nums">
									{dashboard?.openOrders[status] ?? 0}
								</span>
							</div>
						))}
					</CardContent>
				</Card>
			</div>

			<Card>
				<CardHeader>
					<CardTitle>Best sellers, last 30 days</CardTitle>
				</CardHeader>
				<CardContent>
					{isLoading ? (
						<Skeleton className="h-40 w-full" />
					) : dashboard?.topItems.length ? (
						<table className="w-full text-sm">
							<thead>
								<tr className="text-left text-xs text-muted-foreground">
									<th className="pb-2 font-medium">Item</th>
									<th className="pb-2 text-right font-medium">Sold</th>
									<th className="pb-2 text-right font-medium">Sales</th>
								</tr>
							</thead>
							<tbody className="divide-y">
								{dashboard.topItems.map((item) => (
									<tr key={item.name}>
										<td className="py-2">{item.name}</td>
										<td className="py-2 text-right tabular-nums">
											{item.quantity}
										</td>
										<td className="py-2 text-right tabular-nums">
											{kes(item.sales)}
										</td>
									</tr>
								))}
							</tbody>
						</table>
					) : (
						<p className="py-6 text-center text-sm text-muted-foreground">
							No sales yet. Share your menu link to get the first orders in.
						</p>
					)}
				</CardContent>
			</Card>
		</div>
	)
}

DashboardPage.layout = {
	breadcrumbs: [{ title: "Dashboard", href: "/admin/dashboard" }],
}
