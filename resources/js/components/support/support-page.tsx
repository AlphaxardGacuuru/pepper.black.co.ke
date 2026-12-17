import Heading from "@/components/heading"
import { SupportChat } from "@/components/support/support-chat"
import { Head } from "@/lib/spa"

/**
 * The help chat as a full page. The same conversation shows in the admin
 * and customer portals, and "Black Pepper replied" notifications link here.
 */
export function SupportPage() {
	return (
		<>
			<Head title="Help & support" />

			<div className="mx-auto flex h-[calc(100dvh-12rem)] w-full max-w-2xl flex-col gap-4 md:h-[calc(100dvh-8rem)]">
				<Heading
					variant="small"
					title="Help & support"
					description="Our assistant answers right away. A person takes over when needed."
				/>
				<div className="min-h-0 flex-1 overflow-hidden rounded-2xl border bg-background">
					<SupportChat />
				</div>
			</div>
		</>
	)
}
