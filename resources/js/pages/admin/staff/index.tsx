import StaffList from "@/components/staff/StaffList"
import { useApp } from "@/contexts/AppContext"
import { kitchenFilter } from "@/queries/kitchens"

export default function StaffIndexPage() {
	const { selectedKitchenId } = useApp()
	const kitchenId = kitchenFilter(selectedKitchenId)

	return <StaffList kitchenId={kitchenId} />
}

StaffIndexPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Staff", href: "/admin/staff" },
	],
}
