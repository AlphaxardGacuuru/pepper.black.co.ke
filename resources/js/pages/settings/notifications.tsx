import Heading from "@/components/heading"
import PushNotificationSettings from "@/components/push-notification-settings"
import { Checkbox } from "@/components/ui/checkbox"
import { Skeleton } from "@/components/ui/skeleton"
import { Head } from "@/lib/spa"
import toast from "@/lib/toast"
import { errorMessage } from "@/queries/stores"
import {
	type NotificationCategory,
	type NotificationChannel,
	useNotificationPreferences,
	useUpdateNotificationPreference,
} from "@/queries/notifications"
import { edit } from "@/routes/notification-preferences"

const CHANNELS: { key: NotificationChannel; label: string }[] = [
	{ key: "inApp", label: "In app" },
	{ key: "push", label: "Push" },
	{ key: "email", label: "Email" },
]

// Three equal channel columns beside a flexible label column
const ROW = "grid grid-cols-[1fr_repeat(3,3.5rem)] items-center gap-2"

function CategoryRow({ category }: { category: NotificationCategory }) {
	const update = useUpdateNotificationPreference()

	return (
		<div className={`${ROW} py-3`}>
			<div className="min-w-0">
				<p className="text-sm font-medium">{category.label}</p>
				<p className="text-xs text-muted-foreground">{category.description}</p>
				{category.locked.includes("push") && (
					<p className="text-xs text-muted-foreground">Push is always on.</p>
				)}
			</div>
			{CHANNELS.map((channel) => (
				<div
					key={channel.key}
					className="flex justify-center">
					<Checkbox
						aria-label={`${category.label}: ${channel.label}`}
						checked={category.channels[channel.key]}
						disabled={category.locked.includes(channel.key)}
						onCheckedChange={(checked) =>
							update.mutate(
								{
									category: category.key,
									channel: channel.key,
									enabled: checked === true,
								},
								{
									onError: (error) =>
										toast.error(
											errorMessage(error, "Unable to save that setting.")
										),
								}
							)
						}
					/>
				</div>
			))}
		</div>
	)
}

/**
 * Push for this device, then where each notification arrives. Someone who
 * runs or works in a store sees the store ones; everyone else the
 * customer ones.
 */
export default function Notifications() {
	const { data, isLoading } = useNotificationPreferences()

	// In order, grouped (Object.groupBy is missing on older phones)
	const groups = new Map<string, NotificationCategory[]>()
	for (const category of data?.categories ?? []) {
		groups.set(category.group, [
			...(groups.get(category.group) ?? []),
			category,
		])
	}

	return (
		<>
			<Head title="Notifications" />

			<h1 className="sr-only">Notifications</h1>

			<div className="space-y-10">
				<div className="space-y-4">
					<Heading
						variant="small"
						title="This device"
						description="Push notifications are turned on per browser or phone."
					/>
					<PushNotificationSettings />
				</div>

				<div className="space-y-4">
					<Heading
						variant="small"
						title="What to notify you about"
						description={`Choose where each notification arrives. Emails go to ${data?.email ?? "your login email"}. Receipts and security emails always go out.`}
					/>

					{isLoading ? (
						<div className="space-y-3">
							<Skeleton className="h-14 w-full" />
							<Skeleton className="h-14 w-full" />
						</div>
					) : (
						[...groups].map(([group, categories]) => (
							<section
								key={group}
								className="rounded-lg border px-4">
								<div
									className={`${ROW} border-b py-2 text-xs font-medium text-muted-foreground`}>
									<h2 className="text-sm text-foreground">{group}</h2>
									{CHANNELS.map((channel) => (
										<span
											key={channel.key}
											className="text-center">
											{channel.label}
										</span>
									))}
								</div>
								<div className="divide-y">
									{categories.map((category) => (
										<CategoryRow
											key={category.key}
											category={category}
										/>
									))}
								</div>
							</section>
						))
					)}
				</div>
			</div>
		</>
	)
}

Notifications.layout = {
	breadcrumbs: [
		{
			title: "Notifications",
			href: edit(),
		},
	],
}
