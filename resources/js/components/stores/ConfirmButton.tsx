import type { ReactNode } from "react"
import { Button } from "@/components/ui/button"
import {
	Dialog,
	DialogClose,
	DialogContent,
	DialogDescription,
	DialogFooter,
	DialogTitle,
	DialogTrigger,
} from "@/components/ui/dialog"

type Props = {
	/** The trigger button's content. */
	children: ReactNode
	title: string
	description: string
	confirmText: string
	onConfirm: () => void
	variant?: "destructive" | "secondary" | "outline"
	size?: "sm" | "default" | "icon"
	disabled?: boolean
	"aria-label"?: string
	className?: string
}

/** A button that asks before doing something it can't undo. */
export default function ConfirmButton({
	children,
	title,
	description,
	confirmText,
	onConfirm,
	variant = "destructive",
	size = "sm",
	disabled,
	className,
	...props
}: Props) {
	return (
		<Dialog>
			<DialogTrigger asChild>
				<Button
					variant={variant}
					size={size}
					disabled={disabled}
					className={className}
					aria-label={props["aria-label"]}>
					{children}
				</Button>
			</DialogTrigger>
			<DialogContent>
				<DialogTitle>{title}</DialogTitle>
				<DialogDescription>{description}</DialogDescription>
				<DialogFooter className="gap-2">
					<DialogClose asChild>
						<Button variant="secondary">Cancel</Button>
					</DialogClose>
					<DialogClose asChild>
						<Button
							variant={variant === "outline" ? "default" : variant}
							onClick={onConfirm}>
							{confirmText}
						</Button>
					</DialogClose>
				</DialogFooter>
			</DialogContent>
		</Dialog>
	)
}
