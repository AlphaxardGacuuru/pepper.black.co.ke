import { useState } from "react"
import MenuBoard from "@/components/menu/MenuBoard"
import { Card, CardContent } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { useApp } from "@/contexts/AppContext"
import { storeFilter, useStoreOptions } from "@/queries/stores"

/**
 * One store's menu: `?storeId=` (from a store's card), else the
 * store picked in the header, else the first one. `?add=1` opens the add
 * category dialog (straight after adding a store).
 */
export default function MenuIndexPage() {
	const { selectedStoreId, setSelectedStoreId } = useApp()
	const { data: stores = [], isLoading } = useStoreOptions()
	const params = new URLSearchParams(window.location.search)
	const [linkedStoreId, setLinkedStoreId] = useState(params.get("storeId"))

	const storeId = linkedStoreId ?? storeFilter(selectedStoreId) ?? stores[0]?.id

	if (isLoading) {
		return <Skeleton className="h-96 w-full" />
	}

	if (!storeId) {
		return (
			<Card>
				<CardContent className="space-y-4 py-10 text-center">
					<p className="text-muted-foreground">
						Add your store first, then its menu.
					</p>
					<Link
						href="/admin/stores/create"
						variant="outline"
						size="sm"
						text="Add store"
					/>
				</CardContent>
			</Card>
		)
	}

	return (
		<MenuBoard
			key={storeId}
			storeId={storeId}
			stores={stores}
			startAdding={params.get("add") === "1"}
			onStoreChange={(id) => {
				setLinkedStoreId(null)
				setSelectedStoreId(id)
			}}
		/>
	)
}

MenuIndexPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Menu", href: "/admin/menu" },
	],
}
