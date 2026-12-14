import { ShieldCheck } from "lucide-react"
import { RolePermissionGroups } from "@/components/roles/RolePermissions"
import {
	Card,
	CardContent,
	CardDescription,
	CardHeader,
	CardTitle,
} from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { useRole } from "@/queries/roles"

export default function RoleShowPage({ id }: { id: string }) {
	const { data: role, isLoading, isError } = useRole(id)

	return (
		<Card className="mx-auto max-w-3xl">
			<CardHeader>
				<div className="flex flex-wrap items-start justify-between gap-3">
					<div className="flex items-center gap-3">
						<div className="rounded-full bg-primary/10 p-2 text-primary">
							<ShieldCheck className="size-5" />
						</div>
						<div>
							<CardTitle>
								{role?.name ?? <Skeleton className="h-5 w-32" />}
							</CardTitle>
							<CardDescription>
								{role
									? `${role.permissions.length} permissions`
									: "Loading permissions"}
							</CardDescription>
						</div>
					</div>
					<Link
						href="/admin/roles"
						variant="outline"
						size="sm"
						text="Back to roles"
					/>
				</div>
			</CardHeader>
			<CardContent>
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
						This role couldn't be loaded.
					</p>
				)}
				{role && <RolePermissionGroups permissions={role.permissions} />}
			</CardContent>
		</Card>
	)
}

RoleShowPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Roles", href: "/admin/roles" },
		{ title: "Role", href: "" },
	],
}
