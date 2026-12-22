import type { LucideIcon } from "lucide-react"

/** Icon + title heading for a form section. */
export default function SectionHeader({
	icon: Icon,
	title,
}: {
	icon: LucideIcon
	title: string
}) {
	return (
		<div className="flex items-center gap-2">
			<div className="rounded-lg bg-primary/10 p-1.5 text-primary">
				<Icon className="size-4" />
			</div>
			<h3 className="text-sm font-semibold text-foreground">{title}</h3>
		</div>
	)
}
