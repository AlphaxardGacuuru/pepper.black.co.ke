import { useState } from "react"
import type { FormEvent } from "react"
import { Button } from "@/components/ui/button"
import {
	Dialog,
	DialogContent,
	DialogDescription,
	DialogHeader,
	DialogTitle,
} from "@/components/ui/dialog"
import { Input } from "@/components/ui/input"
import { Spinner } from "@/components/ui/spinner"
import toast from "@/lib/toast"
import { errorMessage, fieldErrors, type FieldErrors } from "@/queries/kitchens"
import { useCreateMenuCategory, type MenuCategory } from "@/queries/menu-items"

/**
 * Open with the category a sub category goes under, or null for a
 * category of its own.
 */
export type MenuCategoryDialogState = { parent: MenuCategory | null } | null

type Props = {
	state: MenuCategoryDialogState
	kitchenId: string
	onClose: () => void
}

/**
 * Adds a category (Main course, Drinks), or a sub category under one (Rice
 * under Main course), to the end of the menu. Only the X closes it.
 */
export default function MenuCategoryDialog({
	state,
	kitchenId,
	onClose,
}: Props) {
	const createMenuCategory = useCreateMenuCategory()
	const [name, setName] = useState("")
	const [errors, setErrors] = useState<FieldErrors>({})
	const parent = state?.parent ?? null

	const close = () => {
		setName("")
		setErrors({})
		onClose()
	}

	const onSubmit = (event: FormEvent) => {
		event.preventDefault()
		setErrors({})

		createMenuCategory.mutate(
			{ kitchenId, name, parentId: parent?.id ?? null },
			{
				onSuccess: (response) => {
					toast.success(response.message)
					close()
				},
				onError: (error) => {
					setErrors(fieldErrors(error))
					toast.error("Couldn't add it", {
						description: errorMessage(error, "Please try again."),
					})
				},
			}
		)
	}

	return (
		<Dialog
			open={!!state}
			onOpenChange={(open) => !open && close()}>
			<DialogContent
				onInteractOutside={(event) => event.preventDefault()}
				onEscapeKeyDown={(event) => event.preventDefault()}>
				<DialogHeader>
					<DialogTitle>
						{parent ? `Add sub category to ${parent.name}` : "Add category"}
					</DialogTitle>
					<DialogDescription>
						{parent
							? "Dishes in it are ordered as its name with the dish, e.g. Rice · Beef."
							: "Group your menu, e.g. Main course, Snacks, Drinks."}
					</DialogDescription>
				</DialogHeader>
				<form
					onSubmit={onSubmit}
					className="space-y-4">
					{/* Name Start */}
					<Input
						label={parent ? "Name (e.g. Rice)" : "Name (e.g. Main course)"}
						value={name}
						maxLength={100}
						autoFocus
						onChange={(event) => setName(event.target.value)}
						error={errors.name}
						required
					/>
					{/* Name End */}
					<div className="flex justify-end">
						<Button
							type="submit"
							className="w-full sm:w-auto"
							disabled={!name.trim() || createMenuCategory.isPending}>
							{createMenuCategory.isPending ? "Saving..." : "Save"}
							{createMenuCategory.isPending && <Spinner />}
						</Button>
					</div>
				</form>
			</DialogContent>
		</Dialog>
	)
}
