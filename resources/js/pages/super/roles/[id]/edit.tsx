import { useNavigate } from "@tanstack/react-router"
import RoleForm from "@/components/roles/RoleForm"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Skeleton } from "@/components/ui/skeleton"
import { Head } from "@/lib/spa"
import toast from "@/lib/toast"
import { errorMessage, fieldErrors } from "@/queries/stores"
import { useRole, useSaveRole } from "@/queries/roles"

export default function SuperRoleEditPage({ id }: { id: string }) {
	const navigate = useNavigate()
	const { data: cachedRole, isFetchedAfterMount, isError } = useRole(id)
	// The form copies its values once, so it waits for this visit's data
	// rather than starting from a cached copy that may predate the last save.
	const role = isFetchedAfterMount ? cachedRole : undefined
	const saveRole = useSaveRole(id)

	return (
		<>
			<Head title="Edit role" />
			<Card className="mx-auto max-w-4xl">
				<CardHeader>
					<CardTitle>Edit {role?.name ?? "role"}</CardTitle>
				</CardHeader>
				<CardContent>
					{!role && !isError && (
						<div className="space-y-2">
							{Array.from({ length: 6 }).map((_, index) => (
								<Skeleton
									key={index}
									className="h-12 w-full"
								/>
							))}
						</div>
					)}
					{isError && (
						<p className="py-8 text-center text-sm text-muted-foreground">
							This role couldn't be loaded.
						</p>
					)}
					{role && (
						<RoleForm
							key={role.id}
							role={role}
							submitText="Update role"
							submittingText="Updating..."
							submitting={saveRole.isPending}
							cancelHref="/super/roles"
							errors={fieldErrors(saveRole.error)}
							onSubmit={(values) =>
								saveRole.mutate(values, {
									onSuccess: (response) => {
										toast.success(response.message ?? "Role updated")
										navigate({ to: "/super/roles" })
									},
									onError: (error) =>
										toast.error("Couldn't update the role", {
											description: errorMessage(
												error,
												"Please check the form and try again."
											),
										}),
								})
							}
						/>
					)}
				</CardContent>
			</Card>
		</>
	)
}

SuperRoleEditPage.layout = {
	breadcrumbs: [
		{ title: "Super", href: "/super/dashboard" },
		{ title: "Roles", href: "/super/roles" },
		{ title: "Edit Role", href: "" },
	],
}
