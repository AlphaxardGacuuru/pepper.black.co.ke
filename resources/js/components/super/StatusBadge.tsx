import { Badge } from "@/components/ui/badge"
import { cn } from "@/lib/utils"

/** Payout / transfer / subscription statuses aren't one fixed enum
 *  (Kopokopo sends "Processed", "Transferred", "Failed", ...), so this
 *  buckets by keyword. */
export function statusTone(
	status: string | null | undefined
): "success" | "danger" | "warning" | "muted" {
	const value = status?.toLowerCase() ?? ""

	if (/fail|reject|declin|error|cancel|expired/.test(value)) {
		return "danger"
	}
	if (/paid|process|transfer|complet|success|active|received/.test(value)) {
		return "success"
	}
	if (/pend|queue|wait|initiat/.test(value)) {
		return "warning"
	}

	return "muted"
}

const toneClasses = {
	success:
		"border-transparent bg-emerald-500/10 text-emerald-700 dark:text-emerald-400",
	danger: "border-transparent bg-destructive/10 text-destructive",
	warning:
		"border-transparent bg-amber-500/10 text-amber-700 dark:text-amber-400",
	muted: "border-transparent bg-muted text-muted-foreground",
}

export default function StatusBadge({
	status,
	className,
}: {
	status: string | null | undefined
	className?: string
}) {
	return (
		<Badge
			variant="outline"
			className={cn("capitalize", toneClasses[statusTone(status)], className)}>
			{status ?? "Unknown"}
		</Badge>
	)
}
