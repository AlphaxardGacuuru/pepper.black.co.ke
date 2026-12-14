import RoleList from "@/components/roles/RoleList"

export default function RolesIndexPage() {
	return <RoleList basePath="/admin/roles" />
}

RolesIndexPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Roles", href: "/admin/roles" },
	],
}
