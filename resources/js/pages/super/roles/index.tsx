import RoleList from "@/components/roles/RoleList"
import { Head } from "@/lib/spa"

export default function SuperRolesIndexPage() {
	return (
		<>
			<Head title="Roles" />
			<RoleList
				manage
				basePath="/super/roles"
			/>
		</>
	)
}

SuperRolesIndexPage.layout = {
	breadcrumbs: [
		{ title: "Super", href: "/super/dashboard" },
		{ title: "Roles", href: "/super/roles" },
	],
}
