import type { LucideIcon } from "lucide-react"
import { Card, CardContent } from "@/components/ui/card"
import { Skeleton } from "@/components/ui/skeleton"
import { cn } from "@/lib/utils"

type Tone = "default" | "success" | "danger" | "warning" | "info"

type Props = {
	label: string
	value: number | string | undefined
	icon: LucideIcon
	/** Shown before the number, e.g. "KES". */
	prefix?: string
	hint?: string
	tone?: Tone
	loading?: boolean
}

const toneClasses: Record<Tone, string> = {
	default: "bg-primary/10 text-primary",
	success: "bg-emerald-500/10 text-emerald-600 dark:text-emerald-400",
	danger: "bg-red-500/10 text-red-600 dark:text-red-400",
	warning: "bg-amber-500/10 text-amber-600 dark:text-amber-400",
	info: "bg-sky-500/10 text-sky-600 dark:text-sky-400",
}

export function formatAmount(value: number | string | undefined): string {
	if (value === undefined) {
		return ""
	}
	if (typeof value === "string") {
		return value
	}

	return value.toLocaleString(undefined, { maximumFractionDigits: 2 })
}

export default function SuperStatCard({
	label,
	value,
	icon: Icon,
	prefix,
	hint,
	tone = "default",
	loading = false,
}: Props) {
	return (
		<Card className="py-4 sm:py-6">
			<CardContent className="flex items-center justify-between gap-3 px-4 sm:px-6">
				<div className="min-w-0">
					{loading || value === undefined ? (
						<Skeleton className="mb-1.5 h-7 w-24" />
					) : (
						<p className="truncate text-xl font-semibold tracking-tight tabular-nums sm:text-2xl">
							{prefix && (
								<span className="mr-1 text-sm font-medium text-muted-foreground">
									{prefix}
								</span>
							)}
							{formatAmount(value)}
						</p>
					)}
					<p className="text-sm leading-tight text-muted-foreground">{label}</p>
					{hint && (
						<p className="mt-0.5 text-xs text-muted-foreground/80">{hint}</p>
					)}
				</div>
				<div
					className={cn(
						"flex size-11 shrink-0 items-center justify-center rounded-xl sm:size-14",
						toneClasses[tone]
					)}>
					<Icon className="size-5 sm:size-6" />
				</div>
			</CardContent>
		</Card>
	)
}
