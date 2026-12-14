import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import type { MutationResponse, Paginated } from "@/queries/kitchens"

/** Roles and permissions are keyed by uuid; RoleResource exposes it as `id`. */
export type RolePermission = { id: string; name: string }

export type Role = {
	id: string
	name: string
	permissions: RolePermission[]
	createdAt: string | null
}

export type RolePayload = {
	name?: string
	permissionIds: string[]
}

/** Raw Permission models from api/permissions (primary key `uuid`). */
type PermissionModel = { uuid: string; name: string }

export function useRoles(name = "", page = 1) {
	return useQuery({
		queryKey: ["roles", "list", name, page],
		queryFn: () =>
			Axios.get<Paginated<Role>>("api/roles", {
				params: { name: name || undefined, page },
			}).then((response) => response.data),
		placeholderData: (previous) => previous,
	})
}

export function useRole(id: string) {
	return useQuery({
		queryKey: ["roles", "details", id],
		queryFn: () =>
			Axios.get<{ data: Role }>(`api/roles/${id}`).then(
				(response) => response.data.data
			),
	})
}

export function usePermissions() {
	return useQuery({
		queryKey: ["permissions"],
		queryFn: () =>
			Axios.get<{ data: PermissionModel[] }>("api/permissions").then(
				(response) =>
					response.data.data.map(
						(permission): RolePermission => ({
							id: permission.uuid,
							name: permission.name,
						})
					)
			),
		staleTime: 5 * 60 * 1000,
	})
}

export function useSaveRole(id?: string) {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (payload: RolePayload) =>
			(id
				? Axios.put<MutationResponse<Role>>(`api/roles/${id}`, payload)
				: Axios.post<MutationResponse<Role>>("api/roles", payload)
			).then((response) => response.data),
		onSettled: () => {
			queryClient.invalidateQueries({ queryKey: ["roles"] })
			queryClient.invalidateQueries({ queryKey: ["super", "roles"] })
			queryClient.invalidateQueries({ queryKey: ["staff-form", "roles"] })
		},
	})
}

export function useDeleteRole() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (id: string) =>
			Axios.delete<MutationResponse<Role>>(`api/roles/${id}`).then(
				(response) => response.data
			),
		onSettled: () => {
			queryClient.invalidateQueries({ queryKey: ["roles"] })
			queryClient.invalidateQueries({ queryKey: ["super", "roles"] })
			queryClient.invalidateQueries({ queryKey: ["staff-form", "roles"] })
		},
	})
}

export type PermissionGroup = {
	entity: string
	permissions: (RolePermission & { action: string })[]
}

/** "view menu items" -> entity "menu items", action "view". */
export function groupPermissions(
	permissions: RolePermission[]
): PermissionGroup[] {
	const groups = new Map<string, PermissionGroup>()

	permissions.forEach((permission) => {
		const [action, ...rest] = permission.name.split(" ")
		const entity = rest.join(" ").replace(/_/g, " ") || action
		const group = groups.get(entity) ?? { entity, permissions: [] }

		group.permissions.push({ ...permission, action })
		groups.set(entity, group)
	})

	return Array.from(groups.values()).sort((first, second) =>
		first.entity.localeCompare(second.entity)
	)
}
