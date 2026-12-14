import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import type { Paginated } from "@/queries/kitchens"

/** A platform setting (the `settings` table; `value` is stored as JSON). */
export type Setting = {
	id: number
	key: string
	value: unknown
	created_at: string | null
	updated_at: string | null
}

export function useSettings() {
	return useQuery({
		queryKey: ["settings", "all"],
		queryFn: () =>
			Axios.get<{ data: Setting[] }>("api/settings").then(
				(response) => response.data.data
			),
	})
}

/** Creates or replaces the setting `key` (super admin). */
export function useSaveSetting() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (payload: { key: string; value: string }) =>
			Axios.post<{ saved: boolean; message: string; setting: Setting }>(
				"api/settings",
				payload
			).then((response) => response.data),
		onSettled: () => {
			queryClient.invalidateQueries({ queryKey: ["settings"] })
		},
	})
}

/** IntegrationResource (snake_case keys). */
export type Integration = {
	id: number
	service: string
	event_type: string
	external_id: string | null
	url: string | null
	status: string
	created_at: string | null
	updated_at: string | null
}

export function useIntegrations(service: string, page = 1) {
	return useQuery({
		queryKey: ["integrations", service, page],
		queryFn: () =>
			Axios.get<Paginated<Integration>>("api/integrations", {
				params: { service, page },
			}).then((response) => response.data),
		placeholderData: (previous) => previous,
	})
}

/** Subscribes our webhook to Kopokopo's buy goods events. */
export function useSubscribeKopokopo() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: () =>
			Axios.post<{ status: boolean; message: string }>(
				"api/kopokopo/subscribe"
			).then((response) => {
				if (!response.data.status) {
					throw new Error(response.data.message ?? "Subscription failed")
				}

				return response.data
			}),
		onSettled: () => {
			queryClient.invalidateQueries({ queryKey: ["integrations"] })
		},
	})
}
