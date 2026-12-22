import { isAxiosError } from "axios"
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import type { OpeningHours } from "@/lib/opening-hours"
import type { PageMeta } from "@/queries/super"

export type Paginated<T> = { data: T[]; meta: PageMeta }

/** Laravel's `{status, message, data}` mutation response. */
export type MutationResponse<T> = {
	status: boolean
	message: string
	data: T
}

/** The 422 body's first validation errors, keyed by field. */
export type FieldErrors = Record<string, string>

/** The response message for a failed request, else a fallback. */
export function errorMessage(error: unknown, fallback: string): string {
	if (isAxiosError<{ message?: string }>(error)) {
		return error.response?.data?.message ?? fallback
	}

	return fallback
}

/** `{field: first message}` from a 422 validation response. */
export function fieldErrors(error: unknown): FieldErrors {
	if (!isAxiosError<{ errors?: Record<string, string[]> }>(error)) {
		return {}
	}

	const errors = error.response?.data?.errors ?? {}

	return Object.fromEntries(
		Object.entries(errors).map(([field, messages]) => [field, messages[0]])
	)
}

export type Store = {
	id: string
	userId: string
	ownerName?: string | null
	name: string
	slug: string
	/** The public menu customers order from. */
	url: string
	location: string
	phone: string
	description: string | null
	deliveryFee: number
	offersDelivery: boolean
	offersPickup: boolean
	/** The owner's "taking orders" switch. */
	isOpen: boolean
	/** Working days and hours; null for none set (the switch decides). */
	openingHours: OpeningHours | null
	/** The switch is on and it's within today's hours. */
	isOpenNow: boolean
	/** When it next opens by its hours, if it's closed now. */
	opensAt: string | null
	menuItemsCount?: number
	openOrdersCount?: number
	createdAt: string
}

export type StoreOption = Pick<Store, "id" | "name" | "slug">

/** The body the store create and edit forms send. */
export type StorePayload = {
	name: string
	location: string
	phone: string
	description: string
	deliveryFee: number
	offersDelivery: boolean
	offersPickup: boolean
	isOpen: boolean
	openingHours: OpeningHours | null
}

/**
 * The store id filter for list requests: the store picked in the
 * header, else every store (the server limits it to the user's own).
 */
export function storeFilter(selectedStoreId: string): string | undefined {
	return selectedStoreId && selectedStoreId !== "All"
		? selectedStoreId
		: undefined
}

// ─── Queries ─────────────────────────────────────────────────────────────────

export type StoreListParams = {
	storeId?: string
	name?: string
	page?: number
	perPage?: number
}

export function useStores(params: StoreListParams) {
	return useQuery({
		queryKey: ["stores", "list", params],
		queryFn: () =>
			Axios.get<Paginated<Store>>("api/stores", {
				params: {
					...params,
					name: params.name || undefined,
				},
			}).then((res) => res.data),
		placeholderData: (previous) => previous,
	})
}

export function useStoreOptions({
	enabled = true,
}: { enabled?: boolean } = {}) {
	return useQuery({
		queryKey: ["stores", "options"],
		queryFn: () =>
			Axios.get<{ data: StoreOption[] }>("api/stores", {
				params: { idAndName: true },
			}).then((res) => res.data.data),
		staleTime: 60 * 1000,
		enabled,
	})
}

export function useStore(id: string | undefined) {
	return useQuery({
		queryKey: ["stores", "show", id],
		queryFn: () =>
			Axios.get<{ data: Store }>(`api/stores/${id}`).then(
				(res) => res.data.data
			),
		enabled: !!id,
	})
}

/** Refresh every store list, the header picker and the auth user. */
function useInvalidateStores() {
	const queryClient = useQueryClient()

	return () => {
		queryClient.invalidateQueries({ queryKey: ["stores"] })
		queryClient.invalidateQueries({ queryKey: ["auth"] })
	}
}

export function useCreateStore() {
	const invalidate = useInvalidateStores()

	return useMutation({
		mutationFn: (payload: StorePayload) =>
			Axios.post<MutationResponse<Store>>("api/stores", payload).then(
				(res) => res.data
			),
		onSuccess: invalidate,
	})
}

export function useUpdateStore(id: string) {
	const invalidate = useInvalidateStores()

	return useMutation({
		mutationFn: (payload: Partial<StorePayload>) =>
			Axios.put<MutationResponse<Store>>(`api/stores/${id}`, payload).then(
				(res) => res.data
			),
		onSuccess: invalidate,
	})
}

export function useDeleteStore() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (id: string) =>
			Axios.delete<MutationResponse<{ id: string }>>(`api/stores/${id}`).then(
				(res) => res.data
			),
		onSuccess: (_response, id) => {
			// Forget the deleted store instead of refetching it (404).
			queryClient.removeQueries({ queryKey: ["stores", "show", id] })
			queryClient.invalidateQueries({ queryKey: ["stores"] })
			queryClient.invalidateQueries({ queryKey: ["menu-items"] })
			queryClient.invalidateQueries({ queryKey: ["orders"] })
			queryClient.invalidateQueries({ queryKey: ["auth"] })
		},
	})
}

// ─── Staff ───────────────────────────────────────────────────────────────────

export type StoreStaff = {
	id: string
	userId: string
	name: string
	avatar: string | null
	email: string
	phone: string | null
	storeId: string
	roleNames: string[]
	createdAt: string
}

export function useStoreStaff(
	storeId: string | undefined,
	name: string,
	page = 1,
	roleId?: string,
	perPage = 20
) {
	return useQuery({
		queryKey: ["staff", storeId ?? "all", name, page, roleId, perPage],
		queryFn: () =>
			Axios.get<Paginated<StoreStaff>>("api/staff", {
				params: {
					storeId,
					name: name || undefined,
					page,
					roleId,
					perPage,
				},
			}).then((res) => res.data),
		placeholderData: (previous) => previous,
	})
}
