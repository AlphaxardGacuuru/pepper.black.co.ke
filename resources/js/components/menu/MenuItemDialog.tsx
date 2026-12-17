import { useState } from "react"
import MenuItemForm from "@/components/menu/MenuItemForm"
import {
	Dialog,
	DialogContent,
	DialogDescription,
	DialogHeader,
	DialogTitle,
} from "@/components/ui/dialog"
import toast from "@/lib/toast"
import { errorMessage, fieldErrors, type FieldErrors } from "@/queries/kitchens"
import {
	useCreateMenuItem,
	useUpdateMenuItem,
	type MenuCategory,
	type MenuItem,
	type MenuItemPayload,
} from "@/queries/menu-items"

/** What the dialog is open for: a new item (maybe in a category) or an edit. */
export type MenuItemDialogState =
	| { mode: "create"; menuCategoryId?: string }
	| { mode: "edit"; menuItem: MenuItem }
	| null

type Props = {
	state: MenuItemDialogState
	kitchenId: string
	categories: MenuCategory[]
	onClose: () => void
}

/**
 * Adds or edits a dish over the menu, so the owner never loses their place.
 * Only the X closes it, so a stray tap doesn't throw away what they typed.
 */
export default function MenuItemDialog({
	state,
	kitchenId,
	categories,
	onClose,
}: Props) {
	const createMenuItem = useCreateMenuItem()
	const updateMenuItem = useUpdateMenuItem()
	const [errors, setErrors] = useState<FieldErrors>({})
	// Remounts the form after each "add another", ready for the next item.
	const [formKey, setFormKey] = useState(0)
	const [lastCategoryId, setLastCategoryId] = useState<string | null>()

	const menuItem = state?.mode === "edit" ? state.menuItem : undefined

	const close = () => {
		setErrors({})
		setLastCategoryId(undefined)
		onClose()
	}

	const onError = (error: unknown) => {
		setErrors(fieldErrors(error))
		toast.error("Couldn't save the item", {
			description: errorMessage(error, "Please try again."),
		})
	}

	const onSubmit = (payload: MenuItemPayload, addAnother: boolean) => {
		setErrors({})

		if (menuItem) {
			updateMenuItem.mutate(
				{ id: menuItem.id, ...payload },
				{
					onSuccess: (response) => {
						toast.success(response.message)
						close()
					},
					onError,
				}
			)

			return
		}

		createMenuItem.mutate(payload, {
			onSuccess: (response) => {
				toast.success(response.message)

				if (!addAnother) {
					close()

					return
				}

				// The next dish usually goes in the same category.
				setLastCategoryId(payload.menuCategoryId)
				setFormKey((key) => key + 1)
			},
			onError,
		})
	}

	return (
		<Dialog
			open={!!state}
			onOpenChange={(open) => !open && close()}>
			<DialogContent
				className="max-h-[92dvh] overflow-y-auto sm:max-w-lg"
				onInteractOutside={(event) => event.preventDefault()}
				onEscapeKeyDown={(event) => event.preventDefault()}>
				<DialogHeader>
					<DialogTitle>
						{menuItem ? `Edit ${menuItem.name}` : "Add item"}
					</DialogTitle>
					<DialogDescription>
						{menuItem
							? "Changes show on your menu as soon as you save."
							: "Add a dish or drink you sell."}
					</DialogDescription>
				</DialogHeader>
				{state && (
					<MenuItemForm
						key={menuItem?.id ?? `new-${formKey}`}
						menuItem={menuItem}
						kitchenId={kitchenId}
						categories={categories}
						defaultCategoryId={
							lastCategoryId !== undefined
								? lastCategoryId
								: state.mode === "create"
									? state.menuCategoryId
									: undefined
						}
						submitting={createMenuItem.isPending || updateMenuItem.isPending}
						errors={errors}
						onSubmit={onSubmit}
					/>
				)}
			</DialogContent>
		</Dialog>
	)
}
