import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query"
import NotificationPreferencesController from "@/actions/App/Http/Controllers/Settings/NotificationPreferencesController"
import Axios from "@/lib/axios"

export type NotificationChannel = "inApp" | "push" | "email"

export type NotificationCategory = {
	key: string
	group: string
	label: string
	description: string
	channels: Record<NotificationChannel, boolean>
	/** Always on, shown ticked and disabled. */
	locked: NotificationChannel[]
}

/** The user's portal's categories only: store ones or customer ones. */
export type NotificationPreferencesState = {
	categories: NotificationCategory[]
	email: string
}

const QUERY_KEY = ["notification-preferences"]

export function useNotificationPreferences() {
	return useQuery({
		queryKey: QUERY_KEY,
		queryFn: () =>
			Axios.get<NotificationPreferencesState>(
				NotificationPreferencesController.show.url()
			).then((response) => response.data),
	})
}

type Change = {
	category: string
	channel: NotificationChannel
	enabled: boolean
}

/**
 * Saves one checkbox at a time. It flips straight away and flips back if
 * saving fails.
 */
export function useUpdateNotificationPreference() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: ({ category, channel, enabled }: Change) =>
			Axios.put<NotificationPreferencesState & { message: string }>(
				NotificationPreferencesController.update.url(),
				{ preferences: { [category]: { [channel]: enabled } } }
			).then((response) => response.data),
		onMutate: async ({ category, channel, enabled }) => {
			await queryClient.cancelQueries({ queryKey: QUERY_KEY })
			const previous =
				queryClient.getQueryData<NotificationPreferencesState>(QUERY_KEY)

			queryClient.setQueryData<NotificationPreferencesState>(
				QUERY_KEY,
				(state) =>
					state && {
						...state,
						categories: state.categories.map((item) =>
							item.key === category
								? {
										...item,
										channels: { ...item.channels, [channel]: enabled },
									}
								: item
						),
					}
			)

			return { previous }
		},
		onError: (_error, _change, context) => {
			queryClient.setQueryData(QUERY_KEY, context?.previous)
		},
		onSuccess: (data) => {
			queryClient.setQueryData(QUERY_KEY, data)
		},
	})
}
