import { useState } from "react"
import CustomerOrderRow from "@/components/orders/CustomerOrderRow"
import { Button } from "@/components/ui/button"
import { Card, CardContent } from "@/components/ui/card"
import { Skeleton } from "@/components/ui/skeleton"
import { TabList } from "@/components/ui/tab-list"
import { useCustomerOrders } from "@/queries/customer"

type View = "open" | "all"

const VIEWS = [
	{ id: "open", label: "On their way" },
	{ id: "all", label: "All orders" },
] as const

/** Every order the customer placed while signed in, newest first. */
export default function CustomerOrdersIndexPage() {
	const [view, setView] = useState<View>("open")
	const [page, setPage] = useState(1)

	const { data: orders, isLoading } = useCustomerOrders({
		status: view === "open" ? "open" : undefined,
		page,
	})

	const lastPage = orders?.meta.last_page ?? 1

	return (
		<div className="space-y-6">
			<TabList
				items={VIEWS}
				value={view}
				onValueChange={(value) => {
					setView(value)
					setPage(1)
				}}
				ariaLabel="Orders view"
			/>

			<Card>
				<CardContent className="space-y-4">
					{isLoading ? (
						<div className="space-y-2">
							{Array.from({ length: 5 }).map((_, index) => (
								<Skeleton
									key={index}
									className="h-16 w-full"
								/>
							))}
						</div>
					) : orders?.data.length ? (
						<div className="divide-y">
							{orders.data.map((order) => (
								<CustomerOrderRow
									key={order.id}
									order={order}
								/>
							))}
						</div>
					) : (
						<p className="py-6 text-center text-sm text-muted-foreground">
							{view === "open"
								? "Nothing on its way right now."
								: "No orders yet. Orders you place from a kiosk's menu while signed in show up here."}
						</p>
					)}

					{lastPage > 1 && (
						<div className="flex items-center justify-between gap-2">
							<Button
								variant="outline"
								size="sm"
								disabled={page <= 1}
								onClick={() => setPage(page - 1)}>
								Previous
							</Button>
							<span className="text-sm text-muted-foreground">
								Page {page} of {lastPage}
							</span>
							<Button
								variant="outline"
								size="sm"
								disabled={page >= lastPage}
								onClick={() => setPage(page + 1)}>
								Next
							</Button>
						</div>
					)}
				</CardContent>
			</Card>
		</div>
	)
}

CustomerOrdersIndexPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/customer/dashboard" },
		{ title: "My orders", href: "/customer/orders" },
	],
}
