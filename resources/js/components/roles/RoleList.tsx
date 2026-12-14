import { useState } from "react"
import { Plus } from "lucide-react"
import HeroHeading from "@/components/hero-heading"
import HeroIcon from "@/components/hero-icon"
import { RolePermissionSummary } from "@/components/roles/RolePermissions"
import { useDebouncedValue } from "@/components/super/use-debounced-value"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { DataTable } from "@/components/ui/data-table"
import { Input } from "@/components/ui/input"
import { Link } from "@/components/ui/link"
import toast from "@/lib/toast"
import { errorMessage } from "@/queries/kitchens"
import { type Role, useDeleteRole, useRoles } from "@/queries/roles"

type Props = {
	/** Create, edit and delete (platform owner only); otherwise read-only. */
	manage?: boolean
	/** Where the role pages live, e.g. "/admin/roles" or "/super/roles". */
	basePath: string
}

export default function RoleList({ manage = false, basePath }: Props) {
	const [nameQuery, setNameQuery] = useState("")
	const [page, setPage] = useState(1)
	const name = useDebouncedValue(nameQuery.trim())
	const { data: roles, isLoading, isError } = useRoles(name, page)
	const deleteRole = useDeleteRole()

	const onDelete = (role: Role) =>
		deleteRole.mutate(role.id, {
			onSuccess: (response) =>
				toast.success(response.message ?? `${role.name} deleted`),
			onError: (error) =>
				toast.error("Couldn't delete this role", {
					description: errorMessage(error, "Please try again."),
				}),
		})

	return (
		<div className="space-y-6">
			<Card className="overflow-hidden">
				<CardContent className="flex items-center justify-between gap-4">
					<HeroHeading
						heading="Total Roles"
						data={roles?.meta.total}
					/>
					<HeroIcon icon="ShieldCheck" />
				</CardContent>
			</Card>

			<Card className="overflow-hidden">
				<CardHeader className="pb-4">
					<div className="flex flex-wrap items-center justify-between gap-3">
						<div>
							<CardTitle>Roles</CardTitle>
							{!manage && (
								<p className="mt-1 text-sm text-muted-foreground">
									Roles you can give your staff, and what each one allows.
								</p>
							)}
						</div>
						{manage && (
							<Link
								href={`${basePath}/create`}
								variant="solid"
								size="sm">
								<Plus className="size-4" />
								Add role
							</Link>
						)}
					</div>
				</CardHeader>
				<CardContent className="space-y-4">
					<Input
						type="search"
						label="Search by name"
						value={nameQuery}
						onChange={(event) => {
							setNameQuery(event.target.value)
							setPage(1)
						}}
					/>
					{isError ? (
						<p className="py-8 text-center text-sm text-muted-foreground">
							The roles couldn't be loaded.
						</p>
					) : (
						<DataTable
							rows={roles?.data}
							loading={isLoading}
							getKey={(role) => role.id}
							emptyMessage="No roles found"
							meta={roles?.meta}
							onPageChange={setPage}
							columns={[
								{
									key: "name",
									header: "Name",
									className: "font-medium whitespace-nowrap",
									cell: (role) => role.name,
								},
								{
									key: "permissionCount",
									header: "Permissions",
									className: "tabular-nums",
									cell: (role) => role.permissions.length,
								},
								{
									key: "entities",
									header: "Covers",
									cell: (role) => (
										<RolePermissionSummary permissions={role.permissions} />
									),
								},
							]}
							showHref={
								manage ? undefined : (role) => `${basePath}/${role.id}/show`
							}
							editHref={
								manage ? (role) => `${basePath}/${role.id}/edit` : undefined
							}
							onDelete={manage ? onDelete : undefined}
							canDelete={(role) => role.name !== "Super Admin"}
							getItemLabel={(role) => role.name}
							getDeleteDescription={() =>
								"Everyone holding this role loses its permissions. This can't be undone."
							}
						/>
					)}
				</CardContent>
			</Card>
		</div>
	)
}
