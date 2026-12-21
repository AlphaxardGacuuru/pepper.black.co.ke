import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import type { MutationResponse, Paginated } from "@/queries/kitchens"

export type MenuItem = {
	id: string
	kitchenId: string
	kitchenName?: string | null
	menuCategoryId: string | null
	category: string | null
	name: string
	description: string | null
	image: string | null
	/** The photographer of a photo picked from Unsplash. */
	imageCredit: ImageCredit | null
	price: number
	position: number
	isAvailable: boolean
	createdAt: string
}

/** Unsplash's terms: a photo from there credits its photographer. */
export type ImageCredit = { name: string; url: string }

export type MenuCategory = {
	id: string
	kitchenId: string
	/** The category it sits under, for a subcategory (one level deep). */
	parentId: string | null
	name: string
	position: number
	isAvailable: boolean
	menuItems: MenuItem[]
	/** Only on top-level categories. */
	subcategories?: MenuCategory[]
}

/** A kitchen's whole menu, as the owner arranged it. */
export type Menu = {
	categories: MenuCategory[]
	uncategorised: MenuItem[]
}

export type MenuItemListParams = {
	kitchenId?: string
	search?: string
	page?: number
	perPage?: number
}

/** Every menu query starts with this, so any change refreshes them all. */
const MENU_KEY = "menu-items"

const menuKey = (kitchenId: string | undefined) => [MENU_KEY, "menu", kitchenId]

export function useMenuItems(params: MenuItemListParams) {
	return useQuery({
		queryKey: [MENU_KEY, "list", params],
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

export function useMenu(kitchenId: string | undefined) {
	return useQuery({
		queryKey: menuKey(kitchenId),
		queryFn: () =>
			Axios.get<{ data: MenuCategory[]; uncategorised: MenuItem[] }>(
				"api/menu-categories",
				{ params: { kitchenId } }
			).then(
				(res): Menu => ({
					categories: res.data.data,
					uncategorised: res.data.uncategorised,
				})
			),
		enabled: !!kitchenId,
	})
}

/** The body the add and edit forms send. */
export type MenuItemPayload = {
	kitchenId: string
	name: string
	/** A category or subcategory, or null for none. */
	menuCategoryId: string | null
	description: string
	price: number
	isAvailable: boolean
	/** A photo uploaded through FileUploader, for the item to claim. */
	imageUploadId?: number | null
	/** A photo picked from the AI's suggestions ("unsplash:abc123"). */
	suggestedPhotoId?: string | null
	removeImage?: boolean
}

export function useCreateMenuItem() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (payload: MenuItemPayload) =>
			Axios.post<MutationResponse<MenuItem>>("api/menu-items", payload).then(
				(res) => res.data
			),
		onSuccess: () => queryClient.invalidateQueries({ queryKey: [MENU_KEY] }),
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
		onSuccess: () => queryClient.invalidateQueries({ queryKey: [MENU_KEY] }),
	})
}

export function useDuplicateMenuItem() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (id: string) =>
			Axios.post<MutationResponse<MenuItem>>(
				`api/menu-items/${id}/duplicate`
			).then((res) => res.data),
		onSuccess: () => queryClient.invalidateQueries({ queryKey: [MENU_KEY] }),
	})
}

export function useDeleteMenuItem() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (id: string) =>
			Axios.delete<MutationResponse<{ id: string }>>(
				`api/menu-items/${id}`
			).then((res) => res.data),
		onSuccess: () => queryClient.invalidateQueries({ queryKey: [MENU_KEY] }),
	})
}

export function useCreateMenuCategory() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (payload: {
			kitchenId: string
			name: string
			parentId?: string | null
		}) =>
			Axios.post<MutationResponse<MenuCategory>>(
				"api/menu-categories",
				payload
			).then((res) => res.data),
		onSuccess: () => queryClient.invalidateQueries({ queryKey: [MENU_KEY] }),
	})
}

export function useUpdateMenuCategory() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: ({
			id,
			...payload
		}: {
			id: string
			name?: string
			isAvailable?: boolean
		}) =>
			Axios.put<MutationResponse<MenuCategory>>(
				`api/menu-categories/${id}`,
				payload
			).then((res) => res.data),
		onSuccess: () => queryClient.invalidateQueries({ queryKey: [MENU_KEY] }),
	})
}

export function useDeleteMenuCategory() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (id: string) =>
			Axios.delete<MutationResponse<{ id: string }>>(
				`api/menu-categories/${id}`
			).then((res) => res.data),
		onSuccess: () => queryClient.invalidateQueries({ queryKey: [MENU_KEY] }),
	})
}

/**
 * A drag's result: the categories in their new order, or the items of the
 * list an item was dropped in (null for no category).
 */
export type MenuReorder =
	| { type: "categories"; ids: string[] }
	| { type: "items"; menuCategoryId: string | null; ids: string[] }

/**
 * Saves a drag. The menu shows its new order straight away and goes back
 * if the save fails.
 */
export function useReorderMenu(kitchenId: string | undefined) {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: ({ change }: { change: MenuReorder; menu: Menu }) =>
			change.type === "categories"
				? Axios.put("api/menu-categories/reorder", {
						kitchenId,
						ids: change.ids,
					})
				: Axios.put("api/menu-items/reorder", {
						kitchenId,
						menuCategoryId: change.menuCategoryId,
						ids: change.ids,
					}),
		onMutate: async ({ menu }) => {
			await queryClient.cancelQueries({ queryKey: menuKey(kitchenId) })
			const previous = queryClient.getQueryData<Menu>(menuKey(kitchenId))
			queryClient.setQueryData(menuKey(kitchenId), menu)

			return { previous }
		},
		onError: (_error, _variables, context) =>
			queryClient.setQueryData(menuKey(kitchenId), context?.previous),
		onSettled: () => queryClient.invalidateQueries({ queryKey: [MENU_KEY] }),
	})
}

/** A photo from Unsplash, suggested for a dish. */
export type SuggestedPhoto = {
	/** "unsplash:abc123". */
	id: string
	thumbnail: string
	photographer: string
}

/** The AI's searches for a dish and the photos they found. */
export type PhotoSuggestionResults = {
	queries: string[]
	photos: SuggestedPhoto[]
}

/** The AI's searches for the dish and the photos they found. */
export function useSuggestPhotos() {
	return useMutation({
		mutationFn: (dish: {
			name: string
			category?: string | null
			subcategory?: string | null
			description?: string | null
		}) =>
			Axios.post<{ data: PhotoSuggestionResults }>(
				"api/menu-items/photos/suggest",
				dish
			).then((res) => res.data.data),
	})
}
