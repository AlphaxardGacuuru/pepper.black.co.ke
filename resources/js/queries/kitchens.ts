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

export type Kitchen = {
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

export type KitchenOption = Pick<Kitchen, "id" | "name" | "slug">

/** The body the kitchen create and edit forms send. */
export type KitchenPayload = {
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
 * The kitchen id filter for list requests: the kitchen picked in the
 * header, else every kitchen (the server limits it to the user's own).
 */
export function kitchenFilter(selectedKitchenId: string): string | undefined {
	return selectedKitchenId && selectedKitchenId !== "All"
		? selectedKitchenId
		: undefined
}

// ─── Queries ─────────────────────────────────────────────────────────────────

export type KitchenListParams = {
	kitchenId?: string
	name?: string
	page?: number
	perPage?: number
}

export function useKitchens(params: KitchenListParams) {
	return useQuery({
		queryKey: ["kitchens", "list", params],
		queryFn: () =>
			Axios.get<Paginated<Kitchen>>("api/kitchens", {
				params: {
					...params,
					name: params.name || undefined,
				},
			}).then((res) => res.data),
		placeholderData: (previous) => previous,
	})
}

export function useKitchenOptions({ enabled = true }: { enabled?: boolean } = {}) {
	return useQuery({
		queryKey: ["kitchens", "options"],
		queryFn: () =>
			Axios.get<{ data: KitchenOption[] }>("api/kitchens", {
				params: { idAndName: true },
			}).then((res) => res.data.data),
		staleTime: 60 * 1000,
		enabled,
	})
}

export function useKitchen(id: string | undefined) {
	return useQuery({
		queryKey: ["kitchens", "show", id],
		queryFn: () =>
			Axios.get<{ data: Kitchen }>(`api/kitchens/${id}`).then(
				(res) => res.data.data
			),
		enabled: !!id,
	})
}

/** Refresh every kitchen list, the header picker and the auth user. */
function useInvalidateKitchens() {
	const queryClient = useQueryClient()

	return () => {
		queryClient.invalidateQueries({ queryKey: ["kitchens"] })
		queryClient.invalidateQueries({ queryKey: ["auth"] })
	}
}

export function useCreateKitchen() {
	const invalidate = useInvalidateKitchens()

	return useMutation({
		mutationFn: (payload: KitchenPayload) =>
			Axios.post<MutationResponse<Kitchen>>("api/kitchens", payload).then(
				(res) => res.data
			),
		onSuccess: invalidate,
	})
}

export function useUpdateKitchen(id: string) {
	const invalidate = useInvalidateKitchens()

	return useMutation({
		mutationFn: (payload: Partial<KitchenPayload>) =>
			Axios.put<MutationResponse<Kitchen>>(`api/kitchens/${id}`, payload).then(
				(res) => res.data
			),
		onSuccess: invalidate,
	})
}

export function useDeleteKitchen() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (id: string) =>
			Axios.delete<MutationResponse<{ id: string }>>(`api/kitchens/${id}`).then(
				(res) => res.data
			),
		onSuccess: (_response, id) => {
			// Forget the deleted kitchen instead of refetching it (404).
			queryClient.removeQueries({ queryKey: ["kitchens", "show", id] })
			queryClient.invalidateQueries({ queryKey: ["kitchens"] })
			queryClient.invalidateQueries({ queryKey: ["menu-items"] })
			queryClient.invalidateQueries({ queryKey: ["orders"] })
			queryClient.invalidateQueries({ queryKey: ["auth"] })
		},
	})
}

// ─── Staff ───────────────────────────────────────────────────────────────────

export type KitchenStaff = {
	id: string
	userId: string
	name: string
	avatar: string | null
	email: string
	phone: string | null
	kitchenId: string
	roleNames: string[]
	createdAt: string
}

export function useKitchenStaff(
	kitchenId: string | undefined,
	name: string,
	page = 1,
	roleId?: string,
	perPage = 20
) {
	return useQuery({
		queryKey: ["staff", kitchenId ?? "all", name, page, roleId, perPage],
		queryFn: () =>
			Axios.get<Paginated<KitchenStaff>>("api/staff", {
				params: {
					kitchenId,
					name: name || undefined,
					page,
					roleId,
					perPage,
				},
			}).then((res) => res.data),
		placeholderData: (previous) => previous,
	})
}
