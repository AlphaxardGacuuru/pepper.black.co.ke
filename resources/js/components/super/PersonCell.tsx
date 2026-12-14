import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar"
import { useInitials } from "@/hooks/use-initials"

/** Avatar, name and a muted second line (email/phone). */
export default function PersonCell({
	name,
	avatar,
	detail,
}: {
	name: string | null | undefined
	avatar?: string | null
	detail?: string | null
}) {
	const getInitials = useInitials()
	const displayName = name || "Unknown"

	return (
		<div className="flex min-w-0 items-center gap-3">
			<Avatar className="size-9 shrink-0 overflow-hidden rounded-full">
				{avatar && (
					<AvatarImage
						src={avatar}
						alt={displayName}
					/>
				)}
				<AvatarFallback className="bg-neutral-200 text-xs text-black dark:bg-neutral-700 dark:text-white">
					{getInitials(displayName)}
				</AvatarFallback>
			</Avatar>
			<div className="min-w-0 leading-tight">
				<p className="truncate font-medium">{displayName}</p>
				{detail && (
					<p className="truncate text-xs text-muted-foreground">{detail}</p>
				)}
			</div>
		</div>
	)
}
