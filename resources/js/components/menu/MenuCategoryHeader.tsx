import { useState } from "react"
import type { KeyboardEvent } from "react"
import type { DraggableProvidedDragHandleProps } from "@hello-pangea/dnd"
import {
	EllipsisVertical,
	FolderPlus,
	GripVertical,
	Pencil,
	Plus,
	Trash2,
} from "lucide-react"
import ConfirmDialog from "@/components/stores/ConfirmDialog"
import { Button } from "@/components/ui/button"
import {
	DropdownMenu,
	DropdownMenuContent,
	DropdownMenuItem,
	DropdownMenuSeparator,
	DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu"
import { Switch } from "@/components/ui/switch"
import toast from "@/lib/toast"
import { cn } from "@/lib/utils"
import { errorMessage, fieldErrors } from "@/queries/stores"
import {
	useDeleteMenuCategory,
	useUpdateMenuCategory,
	type MenuCategory,
} from "@/queries/menu-items"

type Props = {
	menuCategory: MenuCategory
	dragHandleProps?: DraggableProvidedDragHandleProps | null
	/** Opens the add item dialog with this category picked. */
	onAdd: (menuCategoryId: string) => void
	/** Left out for sub categories, which can't have their own. */
	onAddSubcategory?: () => void
}

/**
 * The top of a category's card: drag it into place, rename it, add a dish to it,
 * or switch the whole category off (breakfast after 11, say).
 */
export default function MenuCategoryHeader({
	menuCategory,
	dragHandleProps,
	onAdd,
	onAddSubcategory,
}: Props) {
	const updateMenuCategory = useUpdateMenuCategory()
	const deleteMenuCategory = useDeleteMenuCategory()
	const [renaming, setRenaming] = useState(false)
	const [name, setName] = useState(menuCategory.name)
	const [confirmingRemove, setConfirmingRemove] = useState(false)

	const rename = () => {
		setRenaming(false)

		if (!name.trim() || name.trim() === menuCategory.name) {
			setName(menuCategory.name)

			return
		}

		updateMenuCategory.mutate(
			{ id: menuCategory.id, name },
			{
				onSuccess: (response) => toast.success(response.message),
				onError: (error) => {
					setName(menuCategory.name)
					toast.error("Couldn't rename it", {
						description:
							fieldErrors(error).name ??
							errorMessage(error, "Please try again."),
					})
				},
			}
		)
	}

	const onKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
		if (event.key === "Enter") {
			event.currentTarget.blur()
		}

		if (event.key === "Escape") {
			setName(menuCategory.name)
			setRenaming(false)
		}
	}

	// Starts from the saved name, which may have changed since this mounted.
	const startRenaming = () => {
		setName(menuCategory.name)
		setRenaming(true)
	}

	const setAvailable = (isAvailable: boolean) =>
		updateMenuCategory.mutate(
			{ id: menuCategory.id, isAvailable },
			{
				onSuccess: () =>
					toast.success(
						isAvailable
							? `${menuCategory.name} is back on`
							: `${menuCategory.name} is off`,
						{
							description: isAvailable
								? undefined
								: "Customers can't see anything in it.",
						}
					),
				onError: (error) =>
					toast.error("Couldn't change that", {
						description: errorMessage(error, "Please try again."),
					}),
			}
		)

	const remove = () =>
		deleteMenuCategory.mutate(menuCategory.id, {
			onSuccess: (response) =>
				toast.success(response.message, {
					description: "Its items are under Uncategorised.",
				}),
			onError: (error) =>
				toast.error(`Couldn't remove ${menuCategory.name}`, {
					description: errorMessage(error, "Please try again."),
				}),
		})

	return (
		<div className="flex items-center gap-2">
			{dragHandleProps !== undefined && (
				<span
					{...dragHandleProps}
					aria-label={`Move ${menuCategory.name}`}
					className="-ml-1 flex h-8 w-6 shrink-0 cursor-grab items-center justify-center text-muted-foreground hover:text-foreground active:cursor-grabbing">
					<GripVertical className="size-4" />
				</span>
			)}
			<div className="min-w-0 flex-1">
				{renaming ? (
					<>
						{/* Category Name Start */}
						<input
							aria-label="Category name"
							autoFocus
							value={name}
							maxLength={100}
							onChange={(event) => setName(event.target.value)}
							onFocus={(event) => event.currentTarget.select()}
							onBlur={rename}
							onKeyDown={onKeyDown}
							className="h-8 w-full max-w-xs rounded-md border border-primary bg-background px-2 text-sm font-semibold outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
						/>
						{/* Category Name End */}
					</>
				) : (
					<button
						type="button"
						title="Rename"
						onClick={startRenaming}
						className="flex max-w-full items-baseline gap-2 text-left">
						<span
							className={cn(
								"truncate font-semibold",
								menuCategory.parentId
									? "text-sm"
									: "text-sm tracking-wide uppercase",
								menuCategory.isAvailable
									? "text-foreground"
									: "text-muted-foreground line-through"
							)}>
							{menuCategory.name}
						</span>
						<span className="shrink-0 text-xs text-muted-foreground">
							{menuCategory.isAvailable
								? menuCategory.menuItems.length +
									(menuCategory.subcategories ?? []).reduce(
										(total, subcategory) =>
											total + subcategory.menuItems.length,
										0
									)
								: "Off · hidden from customers"}
						</span>
					</button>
				)}
			</div>
			{onAddSubcategory && (
				<Button
					size="sm"
					aria-label={`Add sub category to ${menuCategory.name}`}
					onClick={onAddSubcategory}>
					<FolderPlus className="size-4" />
					<span className="hidden sm:inline">Add sub category</span>
				</Button>
			)}
			<Button
				size="sm"
				aria-label={`Add item to ${menuCategory.name}`}
				onClick={() => onAdd(menuCategory.id)}>
				<Plus className="size-4" />
				<span className="hidden sm:inline">Add item</span>
			</Button>
			<Switch
				aria-label={`${menuCategory.name} on the menu`}
				checked={menuCategory.isAvailable}
				disabled={updateMenuCategory.isPending}
				onCheckedChange={setAvailable}
			/>
			<DropdownMenu>
				<DropdownMenuTrigger asChild>
					<Button
						variant="ghost"
						size="icon"
						className="size-8"
						aria-label={`More for ${menuCategory.name}`}>
						<EllipsisVertical className="size-4" />
					</Button>
				</DropdownMenuTrigger>
				<DropdownMenuContent
					align="end"
					// Keep the focus on the rename field instead of this button.
					onCloseAutoFocus={(event) => event.preventDefault()}>
					<DropdownMenuItem onSelect={startRenaming}>
						<Pencil className="size-4" />
						Rename
					</DropdownMenuItem>
					<DropdownMenuSeparator />
					<DropdownMenuItem
						variant="destructive"
						onSelect={() => setConfirmingRemove(true)}>
						<Trash2 className="size-4" />
						Remove category
					</DropdownMenuItem>
				</DropdownMenuContent>
			</DropdownMenu>
			<ConfirmDialog
				open={confirmingRemove}
				onOpenChange={setConfirmingRemove}
				title={`Remove ${menuCategory.name}?`}
				description={
					menuCategory.subcategories?.length
						? "Its sub categories go too. All their dishes stay on your menu, under Uncategorised."
						: "Its dishes stay on your menu, under Uncategorised."
				}
				confirmText="Remove"
				onConfirm={remove}
			/>
		</div>
	)
}
