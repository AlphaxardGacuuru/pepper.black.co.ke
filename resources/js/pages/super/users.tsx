import { useState } from "react"
import {
	BadgeCheck,
	Store,
	Loader2,
	Search,
	ShieldCheck,
	UserPlus,
	Users,
} from "lucide-react"
import Heading from "@/components/heading"
import PersonCell from "@/components/super/PersonCell"
import SuperStatCard from "@/components/super/SuperStatCard"
import { DataTable } from "@/components/ui/data-table"
import { useDebouncedValue } from "@/components/super/use-debounced-value"
import { Badge } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import { Card, CardContent } from "@/components/ui/card"
import { Checkbox } from "@/components/ui/checkbox"
import {
	Dialog,
	DialogClose,
	DialogContent,
	DialogDescription,
	DialogFooter,
	DialogTitle,
} from "@/components/ui/dialog"
import { Input } from "@/components/ui/input"
import { Skeleton } from "@/components/ui/skeleton"
import { useApp } from "@/contexts/AppContext"
import { Head } from "@/lib/spa"
import toast from "@/lib/toast"
import {
	type SuperUser,
	errorMessage,
	globalRoleNames,
	useAssignRoles,
	useDeleteUser,
	useSuperRoles,
	useSuperUsers,
} from "@/queries/super"

function RoleBadges({ user }: { user: SuperUser }) {
	const roles = globalRoleNames(user)

	if (roles.length === 0) {
		return <span className="text-xs text-muted-foreground">No roles</span>
	}

	return (
		<div className="flex flex-wrap gap-1">
			{roles.map((role) => (
				<Badge
					key={role}
					variant={role === "Super Admin" ? "default" : "outline"}
					className="font-normal">
					{role}
				</Badge>
			))}
		</div>
	)
}

// Push when this account has a device subscribed, then the categories the
// user gets by email as one "Email (n)" badge, so the row stays one line.
// Hovering it lists the categories (labels as on their settings page).
function NotificationsCell({ user }: { user: SuperUser }) {
	const emailLabels = user.emailNotifications ?? []

	const badges = [
		...(user.pushSubscriptionsCount > 0
			? [{ label: "Push", title: undefined }]
			: []),
		...(emailLabels.length > 0
			? [
					{
						label: `Email (${emailLabels.length})`,
						title: emailLabels.join(", "),
					},
				]
			: []),
	]

	if (badges.length === 0) {
		return <span className="text-xs text-muted-foreground">None</span>
	}

	return (
		<div className="flex flex-wrap gap-1">
			{badges.map(({ label, title }) => (
				<Badge
					key={label}
					variant="outline"
					title={title}
					className="font-normal whitespace-nowrap">
					{label}
				</Badge>
			))}
		</div>
	)
}

function RolesDialog({
	user,
	onOpenChange,
}: {
	user: SuperUser | null
	onOpenChange: (open: boolean) => void
}) {
	const { data: roles, isLoading } = useSuperRoles()
	const assignRoles = useAssignRoles()
	const [selected, setSelected] = useState<string[]>([])
	const [forUserId, setForUserId] = useState<string | null>(null)

	// Reset the picks whenever the dialog opens for a different user.
	if (user && user.id !== forUserId) {
		setForUserId(user.id)
		setSelected(globalRoleNames(user))
	} else if (!user && forUserId !== null) {
		setForUserId(null)
	}

	const current = user ? globalRoleNames(user) : []
	const removingAll = current.length > 0 && selected.length === 0

	function toggle(role: string, checked: boolean) {
		setSelected((previous) =>
			checked ? [...previous, role] : previous.filter((item) => item !== role)
		)
	}

	function handleSave() {
		if (!user) {
			return
		}

		assignRoles.mutate(
			{ userId: user.id, roles: selected },
			{
				onSuccess: () => {
					toast.success(`Roles updated for ${user.name}`)
					onOpenChange(false)
				},
				onError: (error) =>
					toast.error("Couldn't update the roles", {
						description: errorMessage(error, "Please try again."),
					}),
			}
		)
	}

	const sortedRoles = [...(roles ?? [])].sort((a, b) =>
		a.name.localeCompare(b.name)
	)

	return (
		<Dialog
			open={user !== null}
			onOpenChange={onOpenChange}>
			<DialogContent className="max-h-[90dvh] overflow-y-auto">
				<DialogTitle>Roles for {user?.name}</DialogTitle>
				<DialogDescription>
					Account-wide roles. Store roles are managed from each store's staff
					page.
				</DialogDescription>

				<div className="grid gap-1 sm:grid-cols-2">
					{isLoading &&
						Array.from({ length: 6 }).map((_, index) => (
							<Skeleton
								key={index}
								className="h-9"
							/>
						))}
					{sortedRoles.map((role) => {
						const checked = selected.includes(role.name)
						const id = `role-${role.id}`

						return (
							<label
								key={role.id}
								htmlFor={id}
								className="flex min-h-11 cursor-pointer items-center gap-3 rounded-md px-2 text-sm hover:bg-accent">
								<Checkbox
									id={id}
									checked={checked}
									onCheckedChange={(value) => toggle(role.name, value === true)}
								/>
								<span className="flex items-center gap-1.5">
									{role.name}
									{role.name === "Super Admin" && (
										<ShieldCheck className="size-3.5 text-primary" />
									)}
								</span>
							</label>
						)
					})}
				</div>

				{removingAll && (
					<p className="text-sm text-amber-600 dark:text-amber-400">
						Pick at least one role. Removing every role isn't supported here
						yet.
					</p>
				)}

				<DialogFooter className="gap-2">
					<DialogClose asChild>
						<Button variant="secondary">Cancel</Button>
					</DialogClose>
					<Button
						disabled={
							assignRoles.isPending || selected.length === 0 || isLoading
						}
						onClick={handleSave}>
						{assignRoles.isPending && <Loader2 className="animate-spin" />}
						Save roles
					</Button>
				</DialogFooter>
			</DialogContent>
		</Dialog>
	)
}

export default function SuperUsers() {
	const { auth } = useApp()
	const [search, setSearch] = useState("")
	const [page, setPage] = useState(1)
	const debouncedSearch = useDebouncedValue(search.trim())
	const { data, isLoading } = useSuperUsers(debouncedSearch, page)
	const [rolesFor, setRolesFor] = useState<SuperUser | null>(null)
	const deleteUser = useDeleteUser()

	const isSelf = (user: SuperUser) => String(user.id) === String(auth?.id)

	function onDelete(user: SuperUser) {
		deleteUser.mutate(user.id, {
			onSuccess: () => toast.success(`${user.name} deleted`),
			onError: (error) =>
				toast.error(`Couldn't delete ${user.name}`, {
					description: errorMessage(error, "Please try again."),
				}),
		})
	}

	return (
		<>
			<Head title="Users" />

			<Heading
				title="Users"
				description={
					data
						? `${data.meta.total.toLocaleString()} accounts. Assign roles or remove accounts.`
						: "Assign roles or remove accounts."
				}
			/>

			<div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
				<SuperStatCard
					label="Total users"
					value={data?.stats.total}
					icon={Users}
					loading={isLoading}
				/>
				<SuperStatCard
					label="Verified email"
					value={data?.stats.verified}
					icon={BadgeCheck}
					tone="success"
					loading={isLoading}
				/>
				<SuperStatCard
					label="Store owners"
					value={data?.stats.storeOwners}
					icon={Store}
					tone="info"
					loading={isLoading}
				/>
				<SuperStatCard
					label="Joined this month"
					value={data?.stats.newThisMonth}
					icon={UserPlus}
					tone="warning"
					loading={isLoading}
				/>
			</div>

			<Card className="gap-4 py-4 sm:py-6">
				<CardContent className="space-y-4 px-4 sm:px-6">
					<div className="relative">
						<Input
							label="Search by name"
							value={search}
							inputMode="search"
							onChange={(event) => {
								setSearch(event.target.value)
								setPage(1)
							}}
						/>
						<Search className="pointer-events-none absolute top-1/2 right-4 size-4 -translate-y-1/2 text-muted-foreground" />
					</div>

					<DataTable<SuperUser>
						rows={data?.data}
						loading={isLoading}
						getKey={(user) => String(user.id)}
						emptyMessage={
							debouncedSearch
								? `No users match "${debouncedSearch}"`
								: "No users yet"
						}
						meta={data?.meta}
						onPageChange={setPage}
						columns={[
							{
								key: "user",
								header: "User",
								cell: (user) => (
									<PersonCell
										name={user.name}
										avatar={user.avatar}
										detail={user.email}
									/>
								),
							},
							{
								key: "phone",
								header: "Phone",
								cell: (user) =>
									user.phone ?? (
										<span className="text-muted-foreground">None</span>
									),
							},
							{
								key: "roles",
								header: "Roles",
								cell: (user) => <RoleBadges user={user} />,
							},
							{
								key: "installed",
								header: "Installed",
								cell: (user) =>
									user.settings?.pwaInstalledAt ? (
										<Badge
											variant="secondary"
											className="border-transparent bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
											Installed
										</Badge>
									) : (
										<span className="text-xs text-muted-foreground">
											Not installed
										</span>
									),
							},
							{
								key: "notifications",
								header: "Notifications",
								cell: (user) => <NotificationsCell user={user} />,
							},
							{
								key: "joined",
								header: "Joined",
								cell: (user) =>
									new Date(user.createdAt).toLocaleDateString(undefined, {
										day: "numeric",
										month: "short",
										year: "numeric",
									}),
							},
						]}
						onEdit={setRolesFor}
						onDelete={onDelete}
						canDelete={(user) => !isSelf(user)}
						getItemLabel={(user) => user.name}
						getDeleteDescription={(user) =>
							`${user.email} will lose access to Black Pepper. Their stores, menus and orders are deleted with them.`
						}
					/>
				</CardContent>
			</Card>

			<RolesDialog
				user={rolesFor}
				onOpenChange={(open) => !open && setRolesFor(null)}
			/>
		</>
	)
}
