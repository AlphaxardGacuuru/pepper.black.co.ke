import { useState } from "react"
import type { DraggableProvidedDragHandleProps } from "@hello-pangea/dnd"
import {
	Copy,
	EllipsisVertical,
	GripVertical,
	Pencil,
	Trash2,
	UtensilsCrossed,
} from "lucide-react"
import ConfirmDialog from "@/components/kitchens/ConfirmDialog"
import InlinePrice from "@/components/menu/InlinePrice"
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
import { errorMessage } from "@/queries/kitchens"
import {
	useDeleteMenuItem,
	useDuplicateMenuItem,
	useUpdateMenuItem,
	type MenuItem,
} from "@/queries/menu-items"

type Props = {
	menuItem: MenuItem
	/** Left out while searching, when the menu can't be rearranged. */
	dragHandleProps?: DraggableProvidedDragHandleProps | null
	isDragging?: boolean
	onEdit: (menuItem: MenuItem) => void
}

/**
 * One dish: drag it into place, tap it to edit, tap the price to change
 * it, and switch it off when it's sold out.
 */
export default function MenuItemRow({
	menuItem,
	dragHandleProps,
	isDragging = false,
	onEdit,
}: Props) {
	const updateMenuItem = useUpdateMenuItem()
	const duplicateMenuItem = useDuplicateMenuItem()
	const deleteMenuItem = useDeleteMenuItem()
	const [confirmingRemove, setConfirmingRemove] = useState(false)

	const setAvailable = (isAvailable: boolean) =>
		updateMenuItem.mutate(
			{ id: menuItem.id, isAvailable },
			{
				onSuccess: () =>
					toast.success(
						isAvailable
							? `${menuItem.name} is back on`
							: `${menuItem.name} marked sold out`
					),
				onError: (error) =>
					toast.error("Couldn't change that", {
						description: errorMessage(error, "Please try again."),
					}),
			}
		)

	const duplicate = () =>
		duplicateMenuItem.mutate(menuItem.id, {
			onSuccess: (response) => {
				toast.success(response.message, {
					description: "It's switched off until you've changed it.",
				})
				onEdit(response.data)
			},
			onError: (error) =>
				toast.error(`Couldn't copy ${menuItem.name}`, {
					description: errorMessage(error, "Please try again."),
				}),
		})

	const remove = () =>
		deleteMenuItem.mutate(menuItem.id, {
			onSuccess: (response) => toast.success(response.message),
			onError: (error) =>
				toast.error(`Couldn't remove ${menuItem.name}`, {
					description: errorMessage(error, "Please try again."),
				}),
		})

	return (
		<div
			className={cn(
				"flex items-center gap-2 bg-card py-2 sm:gap-3",
				isDragging && "rounded-lg px-2 shadow-lg ring-1 ring-primary/40"
			)}>
			{dragHandleProps !== undefined && (
				<span
					{...dragHandleProps}
					aria-label={`Move ${menuItem.name}`}
					className="-ml-1 flex h-10 w-6 shrink-0 cursor-grab items-center justify-center text-muted-foreground hover:text-foreground active:cursor-grabbing">
					<GripVertical className="size-4" />
				</span>
			)}
			<button
				type="button"
				onClick={() => onEdit(menuItem)}
				className="flex min-w-0 flex-1 items-center gap-3 rounded-md text-left">
				{menuItem.image ? (
					<img
						src={menuItem.image}
						alt=""
						loading="lazy"
						className={cn(
							"size-11 shrink-0 rounded-md object-cover",
							!menuItem.isAvailable && "opacity-50 grayscale"
						)}
					/>
				) : (
					<span className="flex size-11 shrink-0 items-center justify-center rounded-md bg-secondary text-primary/60">
						<UtensilsCrossed className="size-4" />
					</span>
				)}
				<span className="min-w-0 flex-1">
					<span
						className={cn(
							"block truncate font-medium",
							!menuItem.isAvailable && "text-muted-foreground line-through"
						)}>
						{menuItem.name}
					</span>
					<span className="block truncate text-xs text-muted-foreground">
						{menuItem.isAvailable
							? menuItem.description || " "
							: "Sold out · customers can't see it"}
					</span>
				</span>
			</button>
			<InlinePrice menuItem={menuItem} />
			<Switch
				aria-label={`${menuItem.name} available`}
				checked={menuItem.isAvailable}
				disabled={updateMenuItem.isPending}
				onCheckedChange={setAvailable}
			/>
			<DropdownMenu>
				<DropdownMenuTrigger asChild>
					<Button
						variant="ghost"
						size="icon"
						className="size-8 shrink-0"
						aria-label={`More for ${menuItem.name}`}>
						<EllipsisVertical className="size-4" />
					</Button>
				</DropdownMenuTrigger>
				<DropdownMenuContent align="end">
					<DropdownMenuItem onSelect={() => onEdit(menuItem)}>
						<Pencil className="size-4" />
						Edit
					</DropdownMenuItem>
					<DropdownMenuItem
						disabled={duplicateMenuItem.isPending}
						onSelect={duplicate}>
						<Copy className="size-4" />
						Duplicate
					</DropdownMenuItem>
					<DropdownMenuSeparator />
					<DropdownMenuItem
						variant="destructive"
						onSelect={() => setConfirmingRemove(true)}>
						<Trash2 className="size-4" />
						Remove
					</DropdownMenuItem>
				</DropdownMenuContent>
			</DropdownMenu>
			<ConfirmDialog
				open={confirmingRemove}
				onOpenChange={setConfirmingRemove}
				title={`Remove ${menuItem.name}?`}
				description="Past orders keep it. To hide it for a while, switch it off instead."
				confirmText="Remove"
				onConfirm={remove}
			/>
		</div>
	)
}
