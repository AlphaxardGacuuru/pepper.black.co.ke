import { useState } from "react"
import Heading from "@/components/heading"
import { Spinner } from "@/components/ui/spinner"
import { Switch } from "@/components/ui/switch"
import { useApp } from "@/contexts/AppContext"
import toast from "@/lib/toast"
import {
	isSuperAdmin as isSuperAdminUser,
	managesAKitchen,
} from "@/middleware/auth"
import {
	type NotificationPreferenceKey,
	isPreferenceEnabled,
	useUpdateNotificationPreferences,
} from "@/queries/notifications"

type Category = {
	key: NotificationPreferenceKey
	label: string
	description: string
}

type Group = {
	title: string
	description: string
	/** Kitchen owners and staff see the admin groups; everyone else the customer ones. */
	portal: "admin" | "customer"
	superAdminOnly?: boolean
	categories: Category[]
}

const GROUPS: Group[] = [
	{
		title: "Your orders",
		description: "Food you order from kitchens.",
		portal: "customer",
		categories: [
			{
				key: "orderUpdateNotification",
				label: "Order updates",
				description:
					"Email me when my order is being prepared, on its way or delivered.",
			},
		],
	},
	{
		title: "Orders",
		description: "Orders placed on your kitchens.",
		portal: "admin",
		categories: [
			{
				key: "newOrderNotification",
				label: "New orders",
				description:
					"Email me every new order. The in-app and push notifications always go out.",
			},
		],
	},
	{
		title: "Referrals",
		description: "People who join through your referral link.",
		portal: "admin",
		categories: [
			{
				key: "referralSignupNotification",
				label: "Referral signups",
				description: "Email me when someone joins using my referral link.",
			},
		],
	},
]

export default function EmailNotificationSettings() {
	const { auth } = useApp()
	const updatePreferences = useUpdateNotificationPreferences()
	const [processingKey, setProcessingKey] =
		useState<NotificationPreferenceKey | null>(null)

	const isSuperAdmin = isSuperAdminUser(auth)
	const settings = auth?.settings

	const portal = managesAKitchen(auth) ? "admin" : "customer"

	const groups = GROUPS.filter(
		(group) =>
			group.portal === portal && (!group.superAdminOnly || isSuperAdmin)
	)

	function handleCheckedChange(
		key: NotificationPreferenceKey,
		checked: boolean
	) {
		setProcessingKey(key)

		updatePreferences.mutate(
			{ [key]: checked },
			{
				onSuccess: () => {
					toast.success(checked ? "Emails turned on" : "Emails turned off")
				},
				onError: () => {
					toast.error("Couldn't update your notification preferences")
				},
				onSettled: () => setProcessingKey(null),
			}
		)
	}

	return (
		<div className="space-y-8">
			{groups.map((group) => (
				<section
					key={group.title}
					className="space-y-4">
					<Heading
						variant="small"
						title={group.title}
						description={group.description}
					/>
					<div className="space-y-4">
						{group.categories.map((category) => (
							<div
								key={category.key}
								className="flex items-center justify-between gap-4">
								<div className="min-w-0 space-y-1">
									<p className="text-sm font-medium">{category.label}</p>
									<p className="text-sm text-muted-foreground">
										{category.description}
									</p>
								</div>
								<div className="flex shrink-0 items-center gap-2">
									{processingKey === category.key && (
										<Spinner className="size-4 text-muted-foreground" />
									)}
									<Switch
										checked={isPreferenceEnabled(settings, category.key)}
										disabled={processingKey !== null}
										onCheckedChange={(checked) =>
											handleCheckedChange(category.key, checked)
										}
										aria-label={`Email ${category.label.toLowerCase()}`}
									/>
								</div>
							</div>
						))}
					</div>
				</section>
			))}
		</div>
	)
}
