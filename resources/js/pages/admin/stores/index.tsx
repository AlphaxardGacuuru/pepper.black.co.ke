import StoreList from "@/components/stores/StoreList"

export default function StoresIndexPage() {
	return <StoreList />
}

StoresIndexPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Stores", href: "/admin/stores" },
	],
}
