import { useState } from "react"
import OrderBoard from "@/components/orders/OrderBoard"
import OrderHistory from "@/components/orders/OrderHistory"
import { TabList } from "@/components/ui/tab-list"
import { useApp } from "@/contexts/AppContext"
import { kitchenFilter } from "@/queries/kitchens"

type View = "live" | "history"

const VIEWS = [
	{ id: "live", label: "Live orders" },
	{ id: "history", label: "All orders" },
] as const

export default function OrdersIndexPage() {
	const { selectedKitchenId } = useApp()
	const [view, setView] = useState<View>("live")
	const kitchenId = kitchenFilter(selectedKitchenId)

	return (
		<div className="space-y-6">
			<TabList
				items={VIEWS}
				value={view}
				onValueChange={setView}
				ariaLabel="Orders view"
			/>

			{view === "live" ? (
				<OrderBoard kitchenId={kitchenId} />
			) : (
				<OrderHistory kitchenId={kitchenId} />
			)}
		</div>
	)
}

OrdersIndexPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Orders", href: "/admin/orders" },
	],
}
