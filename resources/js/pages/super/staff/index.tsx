import StaffList from "@/components/staff/StaffList"
import { Head } from "@/lib/spa"

/** Every store's staff across the platform (super portal scope). */
export default function SuperStaffIndexPage() {
	return (
		<>
			<Head title="Staff" />
			<StaffList basePath="/super/staff" />
		</>
	)
}

SuperStaffIndexPage.layout = {
	breadcrumbs: [
		{ title: "Super", href: "/super/dashboard" },
		{ title: "Staff", href: "/super/staff" },
	],
}
