import { Badge } from "@/components/ui/badge"
import { groupPermissions, type RolePermission } from "@/queries/roles"

/** A short summary for list rows: the entities a role touches. */
export function RolePermissionSummary({
	permissions,
	limit = 6,
}: {
	permissions: RolePermission[]
	limit?: number
}) {
	if (permissions.length === 0) {
		return <span className="text-xs text-muted-foreground">No permissions</span>
	}

	const groups = groupPermissions(permissions)
	const hidden = groups.length - limit

	return (
		<div className="flex flex-wrap gap-1">
			{groups.slice(0, limit).map((group) => (
				<Badge
					key={group.entity}
					variant="outline"
					className="font-normal capitalize">
					{group.entity}
					<span className="text-muted-foreground">
						{group.permissions.length}
					</span>
				</Badge>
			))}
			{hidden > 0 && (
				<Badge
					variant="secondary"
					className="font-normal">
					+{hidden} more
				</Badge>
			)}
		</div>
	)
}

/** Every permission, grouped by entity, as a read-only matrix. */
export function RolePermissionGroups({
	permissions,
}: {
	permissions: RolePermission[]
}) {
	if (permissions.length === 0) {
		return (
			<p className="py-8 text-center text-sm text-muted-foreground">
				This role has no permissions.
			</p>
		)
	}

	return (
		<div className="divide-y rounded-xl border">
			{groupPermissions(permissions).map((group) => (
				<div
					key={group.entity}
					className="flex flex-col gap-2 p-3 sm:flex-row sm:items-center sm:justify-between">
					<p className="text-sm font-medium capitalize">{group.entity}</p>
					<div className="flex flex-wrap gap-1">
						{group.permissions.map((permission) => (
							<Badge
								key={permission.id}
								variant="outline"
								className="font-normal capitalize">
								{permission.action}
							</Badge>
						))}
					</div>
				</div>
			))}
		</div>
	)
}
