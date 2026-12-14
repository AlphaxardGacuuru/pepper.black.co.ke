import { Info } from "lucide-react"
import EmailNotificationSettings from "@/components/email-notification-settings"
import Heading from "@/components/heading"
import { Head } from "@/lib/spa"
import { edit } from "@/routes/notification-preferences"

export default function Notifications() {
	return (
		<>
			<Head title="Notification settings" />

			<h1 className="sr-only">Notification settings</h1>

			<div className="space-y-6">
				<Heading
					variant="small"
					title="Email notifications"
					description="Choose which optional emails you get from Black Pepper"
				/>

				<div className="flex gap-3 rounded-lg border bg-muted/40 p-4 text-sm text-muted-foreground">
					<Info className="mt-0.5 size-4 shrink-0" />
					<p>
						Turning a category off only stops the email. You will still see
						these notifications in the app and as push notifications. Security
						emails are always sent.
					</p>
				</div>

				<EmailNotificationSettings />
			</div>
		</>
	)
}

Notifications.layout = {
	breadcrumbs: [
		{
			title: "Notification settings",
			href: edit(),
		},
	],
}
