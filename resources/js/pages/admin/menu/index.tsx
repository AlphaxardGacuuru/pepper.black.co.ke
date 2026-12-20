import { useState } from "react"
import MenuBoard from "@/components/menu/MenuBoard"
import { Card, CardContent } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { useApp } from "@/contexts/AppContext"
import { kitchenFilter, useKitchenOptions } from "@/queries/kitchens"

/**
 * One kitchen's menu: `?kitchenId=` (from a kitchen's card), else the
 * kitchen picked in the header, else the first one. `?add=1` opens the add
 * category dialog (straight after adding a kitchen).
 */
export default function MenuIndexPage() {
	const { selectedKitchenId, setSelectedKitchenId } = useApp()
	const { data: kitchens = [], isLoading } = useKitchenOptions()
	const params = new URLSearchParams(window.location.search)
	const [linkedKitchenId, setLinkedKitchenId] = useState(
		params.get("kitchenId")
	)

	const kitchenId =
		linkedKitchenId ?? kitchenFilter(selectedKitchenId) ?? kitchens[0]?.id

	if (isLoading) {
		return <Skeleton className="h-96 w-full" />
	}

	if (!kitchenId) {
		return (
			<Card>
				<CardContent className="space-y-4 py-10 text-center">
					<p className="text-muted-foreground">
						Add your kitchen first, then its menu.
					</p>
					<Link
						href="/admin/kitchens/create"
						variant="solid"
						size="sm"
						text="Add kitchen"
					/>
				</CardContent>
			</Card>
		)
	}

	return (
		<MenuBoard
			key={kitchenId}
			kitchenId={kitchenId}
			kitchens={kitchens}
			startAdding={params.get("add") === "1"}
			onKitchenChange={(id) => {
				setLinkedKitchenId(null)
				setSelectedKitchenId(id)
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
