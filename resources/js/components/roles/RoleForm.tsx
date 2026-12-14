import { useMemo, useState } from "react"
import type { FormEvent } from "react"
import { Button } from "@/components/ui/button"
import { Checkbox } from "@/components/ui/checkbox"
import { Input } from "@/components/ui/input"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { Spinner } from "@/components/ui/spinner"
import type { FieldErrors } from "@/queries/kitchens"
import {
	groupPermissions,
	type Role,
	type RolePayload,
	usePermissions,
} from "@/queries/roles"

type Props = {
	role?: Role
	submitText: string
	submittingText: string
	submitting: boolean
	cancelHref: string
	errors?: FieldErrors
	onSubmit: (values: RolePayload) => void
}

/** Checked state for a set of ids: all, some ("indeterminate") or none. */
function checkedState(ids: string[], selected: Set<string>) {
	const count = ids.filter((id) => selected.has(id)).length

	if (count === 0) {
		return false
	}

	return count === ids.length ? true : "indeterminate"
}

export default function RoleForm({
	role,
	submitText,
	submittingText,
	submitting,
	cancelHref,
	errors = {},
	onSubmit,
}: Props) {
	const [name, setName] = useState(role?.name ?? "")
	const [selected, setSelected] = useState<Set<string>>(
		() => new Set(role?.permissions.map((permission) => permission.id))
	)
	const [filter, setFilter] = useState("")
	const { data: permissions, isLoading, isError } = usePermissions()

	const groups = useMemo(
		() => groupPermissions(permissions ?? []),
		[permissions]
	)
	const visibleGroups = groups.filter((group) =>
		group.entity.toLowerCase().includes(filter.trim().toLowerCase())
	)
	const allIds = (permissions ?? []).map((permission) => permission.id)

	const toggle = (ids: string[], checked: boolean) => {
		setSelected((current) => {
			const next = new Set(current)
			ids.forEach((id) => (checked ? next.add(id) : next.delete(id)))

			return next
		})
	}

	const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
		event.preventDefault()

		const trimmed = name.trim()

		onSubmit({
			// The API rejects a "new" name that's already taken, so an
			// unchanged name is left out of updates.
			name: role && trimmed === role.name ? undefined : trimmed,
			permissionIds: Array.from(selected),
		})
	}

	return (
		<form
			className="space-y-6"
			onSubmit={handleSubmit}>
			<Input
				label="Name"
				value={name}
				onChange={(event) => setName(event.target.value)}
				error={errors.name}
				required
			/>

			<div className="space-y-3">
				<div className="flex flex-wrap items-end justify-between gap-3">
					<div>
						<p className="text-sm font-medium">Permissions</p>
						<p className="text-sm text-muted-foreground">
							{selected.size} of {allIds.length} selected
						</p>
					</div>
					<label className="flex items-center gap-2 text-sm">
						<Checkbox
							checked={checkedState(allIds, selected)}
							disabled={allIds.length === 0}
							onCheckedChange={(checked) => toggle(allIds, checked === true)}
						/>
						Select all
					</label>
				</div>

				{errors.permissionIds && (
					<p className="text-sm text-destructive">{errors.permissionIds}</p>
				)}

				<Input
					type="search"
					label="Filter by entity"
					value={filter}
					onChange={(event) => setFilter(event.target.value)}
				/>

				{isLoading && (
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
						The permissions couldn't be loaded.
					</p>
				)}

				{permissions && (
					<div className="max-h-[32rem] divide-y overflow-y-auto rounded-xl border">
						{visibleGroups.length === 0 && (
							<p className="py-8 text-center text-sm text-muted-foreground">
								No entities match.
							</p>
						)}
						{visibleGroups.map((group) => {
							const ids = group.permissions.map((permission) => permission.id)

							return (
								<div
									key={group.entity}
									className="flex flex-col gap-3 p-3 sm:flex-row sm:items-center sm:justify-between">
									<label className="flex items-center gap-2 text-sm font-medium capitalize">
										<Checkbox
											checked={checkedState(ids, selected)}
											onCheckedChange={(checked) =>
												toggle(ids, checked === true)
											}
										/>
										{group.entity}
									</label>
									<div className="flex flex-wrap gap-x-4 gap-y-2 pl-6 sm:pl-0">
										{group.permissions.map((permission) => (
											<label
												key={permission.id}
												className="flex items-center gap-1.5 text-sm capitalize text-muted-foreground">
												<Checkbox
													checked={selected.has(permission.id)}
													onCheckedChange={(checked) =>
														toggle([permission.id], checked === true)
													}
												/>
												{permission.action}
											</label>
										))}
									</div>
								</div>
							)
						})}
					</div>
				)}
			</div>

			<div className="flex flex-wrap justify-end gap-2">
				<Link
					href={cancelHref}
					variant="outline"
					size="sm"
					text="Cancel"
				/>
				<Button
					type="submit"
					disabled={submitting || selected.size === 0}>
					{submitting && <Spinner />}
					{submitting ? submittingText : submitText}
				</Button>
			</div>
		</form>
	)
}
