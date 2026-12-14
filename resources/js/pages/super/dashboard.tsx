import { Banknote, ShoppingBag, Store, Users } from "lucide-react"
import SalesBar from "@/components/dashboard/SalesBar"
import SuperStatCard from "@/components/super/SuperStatCard"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { usePlatformDashboard } from "@/queries/dashboard"

/** The whole platform: people, kitchens, today's orders and sales. */
export default function SuperDashboardPage() {
	const { data: dashboard, isLoading } = usePlatformDashboard()

	return (
		<div className="space-y-6">
			<div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
				<SuperStatCard
					label="Users"
					value={dashboard?.usersCount}
					icon={Users}
					loading={isLoading}
				/>
				<SuperStatCard
					label="Kitchens"
					value={dashboard?.kitchensCount}
					hint={
						dashboard ? `${dashboard.openKitchensCount} taking orders` : undefined
					}
					icon={Store}
					tone="info"
					loading={isLoading}
				/>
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
			</div>

			<div className="grid gap-6 lg:grid-cols-3">
				<Card className="lg:col-span-2">
					<CardHeader>
						<CardTitle>Platform sales, last 7 days</CardTitle>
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
					<CardHeader className="flex flex-row items-center justify-between gap-2">
						<CardTitle>New users</CardTitle>
						<Link
							href="/super/users"
							variant="muted"
							size="none"
							className="normal-case">
							View all
						</Link>
					</CardHeader>
					<CardContent className="divide-y">
						{(dashboard?.newUsers ?? []).map((user) => (
							<div
								key={user.id}
								className="py-2">
								<p className="text-sm font-medium">{user.name}</p>
								<p className="text-xs text-muted-foreground">
									{user.email} · {user.createdAt}
								</p>
							</div>
						))}
					</CardContent>
				</Card>
			</div>
		</div>
	)
}

SuperDashboardPage.layout = {
	breadcrumbs: [{ title: "Dashboard", href: "/super/dashboard" }],
}
