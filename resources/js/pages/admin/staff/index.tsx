import StaffList from "@/components/staff/StaffList"
import { useApp } from "@/contexts/AppContext"
import { storeFilter } from "@/queries/stores"

export default function StaffIndexPage() {
	const { selectedStoreId } = useApp()
	const storeId = storeFilter(selectedStoreId)

	return <StaffList storeId={storeId} />
}

StaffIndexPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Staff", href: "/admin/staff" },
	],
}
