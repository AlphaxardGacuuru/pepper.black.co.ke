import { useMutation, useQueryClient } from "@tanstack/react-query"
import NotificationPreferencesController from "@/actions/App/Http/Controllers/Settings/NotificationPreferencesController"
import Axios from "@/lib/axios"

export type NotificationPreferenceKey =
	| "newOrderNotification"
	| "referralSignupNotification"
	| "orderUpdateNotification"

export type NotificationPreferences = Partial<
	Record<NotificationPreferenceKey, boolean>
>

type UpdatePreferencesResponse = {
	status: boolean
	message: string
	data: NotificationPreferences
}

/**
 * Stored preferences live in `auth.settings`; a missing key means the email
 * is on.
 */
export function isPreferenceEnabled(
	settings: Record<string, unknown> | null | undefined,
	key: NotificationPreferenceKey
): boolean {
	const value = settings?.[key]

	return value === undefined || value === null ? true : Boolean(value)
}

/** PATCH only the changed keys; the server merges them into settings. */
export function useUpdateNotificationPreferences() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: async (changes: NotificationPreferences) => {
			const { action, method } = NotificationPreferencesController.update.form()

			const { data } = await Axios.request<UpdatePreferencesResponse>({
				url: action,
				method,
				data: changes,
			})

			return data
		},
		onSuccess: () => {
			void queryClient.invalidateQueries({ queryKey: ["auth"] })
		},
	})
}
