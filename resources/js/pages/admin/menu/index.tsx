import MenuItemList from "@/components/menu/MenuItemList"
import { useApp } from "@/contexts/AppContext"
import { kitchenFilter } from "@/queries/kitchens"

/** `?kitchenId=` (from a kitchen's card), else the kitchen picked in the header. */
export default function MenuIndexPage() {
	const { selectedKitchenId } = useApp()
	const fromLink = new URLSearchParams(window.location.search).get("kitchenId")

	return (
		<MenuItemList kitchenId={fromLink ?? kitchenFilter(selectedKitchenId)} />
	)
}

MenuIndexPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Menu", href: "/admin/menu" },
	],
}
