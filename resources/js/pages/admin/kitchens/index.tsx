import KitchenList from "@/components/kitchens/KitchenList"

export default function KitchensIndexPage() {
	return <KitchenList />
}

KitchensIndexPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Kitchens", href: "/admin/kitchens" },
	],
}
