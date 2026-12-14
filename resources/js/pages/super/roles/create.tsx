import { useNavigate } from "@tanstack/react-router"
import RoleForm from "@/components/roles/RoleForm"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Head } from "@/lib/spa"
import toast from "@/lib/toast"
import { errorMessage, fieldErrors } from "@/queries/kitchens"
import { useSaveRole } from "@/queries/roles"

export default function SuperRoleCreatePage() {
	const navigate = useNavigate()
	const saveRole = useSaveRole()

	return (
		<>
			<Head title="Add role" />
			<Card className="mx-auto max-w-4xl">
				<CardHeader>
					<CardTitle>Add role</CardTitle>
				</CardHeader>
				<CardContent>
					<RoleForm
						submitText="Create role"
						submittingText="Creating..."
						submitting={saveRole.isPending}
						cancelHref="/super/roles"
						errors={fieldErrors(saveRole.error)}
						onSubmit={(values) =>
							saveRole.mutate(values, {
								onSuccess: (response) => {
									toast.success(response.message ?? "Role created")
									navigate({ to: "/super/roles" })
								},
								onError: (error) =>
									toast.error("Couldn't create the role", {
										description: errorMessage(
											error,
											"Please check the form and try again."
										),
									}),
							})
						}
					/>
				</CardContent>
			</Card>
		</>
	)
}

SuperRoleCreatePage.layout = {
	breadcrumbs: [
		{ title: "Super", href: "/super/dashboard" },
		{ title: "Roles", href: "/super/roles" },
		{ title: "Add Role", href: "" },
	],
}
