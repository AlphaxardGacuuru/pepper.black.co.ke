import { useState } from "react"
import type { ColumnDef } from "@tanstack/react-table"
import { Plus } from "lucide-react"
import { useQueryClient } from "@tanstack/react-query"
import { Badge } from "@/components/ui/badge"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import HeroHeading from "@/components/hero-heading"
import HeroIcon from "@/components/hero-icon"
import { Input } from "@/components/ui/input"
import InviteStaffButton from "@/components/staff/InviteStaffButton"
import { Link } from "@/components/ui/link"
import { SelectField, SelectItem } from "@/components/ui/select"
import PersonCell from "@/components/super/PersonCell"
import { DataTable } from "@/components/ui/data-table"
import { Skeleton } from "@/components/ui/skeleton"
import { useDebouncedValue } from "@/components/super/use-debounced-value"
import { useKitchenStaff, type KitchenStaff } from "@/queries/kitchens"
import { useSuperRoles } from "@/queries/super"
import Axios from "@/lib/axios"
import toast from "@/lib/toast"
import { errorMessage } from "@/queries/kitchens"

function RoleBadges({ staff }: { staff: KitchenStaff }) {
	if (staff.roleNames.length === 0) {
		return <span className="text-xs text-muted-foreground">No roles</span>
	}

	return (
		<div className="flex flex-wrap gap-1">
			{staff.roleNames.map((role) => (
				<Badge
					key={role}
					variant="outline"
					className="font-normal">
					{role}
				</Badge>
			))}
		</div>
	)
}

export default function StaffList({
	kitchenId,
	basePath = "/admin/staff",
}: {
	kitchenId?: string
	/** Where the staff pages live, e.g. "/admin/staff" or "/super/staff". */
	basePath?: string
}) {
	const queryClient = useQueryClient()
	const [nameQuery, setNameQuery] = useState("")
	const [roleId, setRoleId] = useState("all")
	const [page, setPage] = useState(1)
	const [perPage, setPerPage] = useState(20)
	const name = useDebouncedValue(nameQuery)
	const { data: roles } = useSuperRoles()
	const {
		data: staff,
		isLoading,
		isError,
	} = useKitchenStaff(
		kitchenId,
		name,
		page,
		roleId === "all" ? undefined : roleId,
		perPage
	)

	const deleteStaff = (id: string) => {
		Axios.delete(`api/staff/${id}`)
			.then(() => {
				toast.success("Staff member deleted")
				queryClient.invalidateQueries({ queryKey: ["staff"] })
			})
			.catch((error) =>
				toast.error("Couldn't delete staff member", {
					description: errorMessage(error, "Please try again."),
				})
			)
	}

	const columns: ColumnDef<KitchenStaff>[] = [
		{
			id: "name",
			header: "Name",
			enableSorting: false,
			cell: ({ row }) => (
				<PersonCell
					name={row.original.name}
					detail={row.original.email}
					avatar={row.original.avatar}
				/>
			),
		},
		{
			accessorKey: "phone",
			header: "Phone",
			enableSorting: false,
			cell: ({ row }) => row.original.phone ?? "-",
		},
		{
			id: "roles",
			header: "Roles",
			enableSorting: false,
			cell: ({ row }) => <RoleBadges staff={row.original} />,
		},
		{
			accessorKey: "createdAt",
			header: "Since",
			enableSorting: false,
		},
	]

	return (
		<div className="space-y-6">
			<Card className="overflow-hidden">
				<CardContent className="flex items-center justify-between gap-4">
					<HeroHeading
						heading="Total Staff"
						data={staff?.meta.total}
					/>
					<HeroIcon icon="UserCog" />
				</CardContent>
			</Card>

			<Card className="overflow-hidden">
				<CardHeader className="pb-4">
					<div className="flex flex-wrap items-center justify-between gap-3">
						<CardTitle>Staff</CardTitle>
						<div className="flex flex-wrap gap-2">
							<InviteStaffButton />
							<Link
								href={`${basePath}/create`}
								variant="solid"
								size="sm">
								<Plus className="size-4" />
								Add staff
							</Link>
						</div>
					</div>
				</CardHeader>
				<CardContent className="space-y-4">
					<div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
						<Input
							type="search"
							label="Search by name"
							value={nameQuery}
							onChange={(event) => {
								setNameQuery(event.target.value)
								setPage(1)
							}}
						/>
						<SelectField
							label="Role"
							value={roleId}
							onValueChange={(value) => {
								setRoleId(value)
								setPage(1)
							}}>
							<SelectItem value="all">All roles</SelectItem>
							{roles?.map((role) => (
								<SelectItem
									key={role.id}
									value={role.id}
									className="normal-case">
									{role.name}
								</SelectItem>
							))}
						</SelectField>
					</div>
					{isError ? (
						<p className="py-8 text-center text-sm text-muted-foreground">
							The staff list couldn't be loaded.
						</p>
					) : isLoading ? (
						<div className="space-y-2">
							{Array.from({ length: 5 }).map((_, index) => (
								<Skeleton
									key={index}
									className="h-10 w-full"
								/>
							))}
						</div>
					) : (
						<DataTable
							columns={columns}
							data={staff?.data ?? []}
							emptyMessage={
								kitchenId ? "No staff on this kitchen" : "No staff found"
							}
							pagination={{
								currentPage: staff?.meta.current_page ?? 1,
								lastPage: staff?.meta.last_page ?? 1,
								total: staff?.meta.total ?? 0,
								pageSize: perPage,
								onPageChange: setPage,
								onPageSizeChange: (size) => {
									setPerPage(size)
									setPage(1)
								},
							}}
							editHref={(member) => `${basePath}/${member.id}/edit`}
							onDelete={(member) => deleteStaff(member.id)}
							getItemLabel={(member) => member.name}
						/>
					)}
				</CardContent>
			</Card>
		</div>
	)
}
