import type { ReactNode } from "react"
import { cn } from "@/lib/utils"

export type TabListItem<T extends string> = {
	id: T
	label: ReactNode
}

type TabListProps<T extends string> = {
	items: readonly TabListItem<T>[]
	value: T
	onValueChange: (value: T) => void
	ariaLabel: string
	className?: string
	triggerClassName?: string
}

export function TabList<T extends string>({
	items,
	value,
	onValueChange,
	ariaLabel,
	className,
	triggerClassName,
}: TabListProps<T>) {
	return (
		<div
			role="tablist"
			aria-label={ariaLabel}
			// One row, the tabs sharing it equally.
			className={cn(
				"grid auto-cols-fr grid-flow-col gap-1 rounded-lg bg-muted p-1",
				className
			)}>
			{items.map((item) => (
				<button
					key={item.id}
					type="button"
					role="tab"
					aria-selected={value === item.id}
					onClick={() => onValueChange(item.id)}
					className={cn(
						"min-h-9 cursor-pointer rounded-md text-sm font-medium transition-colors",
						value === item.id
							? "bg-primary text-primary-foreground shadow-sm"
							: "text-muted-foreground hover:text-foreground",
						triggerClassName
					)}>
					{item.label}
				</button>
			))}
		</div>
	)
}
