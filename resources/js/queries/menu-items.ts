import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import type { MutationResponse, Paginated } from "@/queries/kitchens"

export type MenuItem = {
	id: string
	kitchenId: string
	kitchenName?: string | null
	name: string
	category: string | null
	description: string | null
	price: number
	isAvailable: boolean
	createdAt: string
}

export type MenuItemListParams = {
	kitchenId?: string
	search?: string
	page?: number
	perPage?: number
}

export function useMenuItems(params: MenuItemListParams) {
	return useQuery({
		queryKey: ["menu-items", "list", params],
		queryFn: () =>
			Axios.get<Paginated<MenuItem>>("api/menu-items", {
				params: {
					...params,
					search: params.search || undefined,
				},
			}).then((res) => res.data),
		placeholderData: (previous) => previous,
	})
}

export function useMenuItem(id: string | undefined) {
	return useQuery({
		queryKey: ["menu-items", "show", id],
		queryFn: () =>
			Axios.get<{ data: MenuItem }>(`api/menu-items/${id}`).then(
				(res) => res.data.data
			),
		enabled: !!id,
	})
}

/** The body the add and edit forms send. */
export type MenuItemPayload = {
	kitchenId: string
	name: string
	category: string
	description: string
	price: number
	isAvailable: boolean
}

export function useCreateMenuItem() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (payload: MenuItemPayload) =>
			Axios.post<MutationResponse<MenuItem>>("api/menu-items", payload).then(
				(res) => res.data
			),
		onSuccess: () => queryClient.invalidateQueries({ queryKey: ["menu-items"] }),
	})
}

export function useUpdateMenuItem() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: ({
			id,
			...payload
		}: Partial<MenuItemPayload> & { id: string }) =>
			Axios.put<MutationResponse<MenuItem>>(
				`api/menu-items/${id}`,
				payload
			).then((res) => res.data),
		onSuccess: () => queryClient.invalidateQueries({ queryKey: ["menu-items"] }),
	})
}

export function useDeleteMenuItem() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (id: string) =>
			Axios.delete<MutationResponse<{ id: string }>>(
				`api/menu-items/${id}`
			).then((res) => res.data),
		onSuccess: (_response, id) => {
			queryClient.removeQueries({ queryKey: ["menu-items", "show", id] })
			queryClient.invalidateQueries({ queryKey: ["menu-items"] })
		},
	})
}
