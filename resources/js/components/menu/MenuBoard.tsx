import { useState } from "react"
import {
	DragDropContext,
	Draggable,
	Droppable,
	type DropResult,
} from "@hello-pangea/dnd"
import { FolderPlus, Plus } from "lucide-react"
import HeroHeading from "@/components/hero-heading"
import HeroIcon from "@/components/hero-icon"
import MenuCategoryHeader from "@/components/menu/MenuCategoryHeader"
import MenuItemRow from "@/components/menu/MenuItemRow"
import MenuCategoryDialog, {
	type MenuCategoryDialogState,
} from "@/components/menu/MenuCategoryDialog"
import MenuItemDialog, {
	type MenuItemDialogState,
} from "@/components/menu/MenuItemDialog"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { SelectField, SelectItem } from "@/components/ui/select"
import { Skeleton } from "@/components/ui/skeleton"
import toast from "@/lib/toast"
import { cn } from "@/lib/utils"
import { errorMessage, type KitchenOption } from "@/queries/kitchens"
import {
	useMenu,
	useReorderMenu,
	type Menu,
	type MenuCategory,
	type MenuItem,
	type MenuReorder,
} from "@/queries/menu-items"

/** The droppable holding the items without a category. */
const UNCATEGORISED = "uncategorised"

/** Drag type for a category's subcategories: "SUB:<category id>". */
const SUBCATEGORIES = "SUB:"

/** Every category and subcategory, in menu order. */
function everyCategory(menu: Menu): MenuCategory[] {
	return menu.categories.flatMap((category) => [
		category,
		...(category.subcategories ?? []),
	])
}

/** The menu with the dragged item or category moved where it was dropped. */
function moved(menu: Menu, result: DropResult): Menu | null {
	const { source, destination, type } = result

	if (
		!destination ||
		(source.droppableId === destination.droppableId &&
			source.index === destination.index)
	) {
		return null
	}

	const reordered = <T,>(list: T[]) => {
		const next = [...list]
		const [entry] = next.splice(source.index, 1)
		next.splice(destination.index, 0, entry)

		return next
	}

	if (type === "CATEGORY") {
		return { ...menu, categories: reordered(menu.categories) }
	}

	if (type.startsWith(SUBCATEGORIES)) {
		const parentId = type.slice(SUBCATEGORIES.length)

		return {
			...menu,
			categories: menu.categories.map((category) =>
				category.id === parentId
					? {
							...category,
							subcategories: reordered(category.subcategories ?? []),
						}
					: category
			),
		}
	}

	const listOf = (id: string) =>
		id === UNCATEGORISED
			? menu.uncategorised
			: (everyCategory(menu).find((category) => category.id === id)
					?.menuItems ?? [])

	const from = [...listOf(source.droppableId)]
	const [item] = from.splice(source.index, 1)
	const to =
		source.droppableId === destination.droppableId
			? from
			: [...listOf(destination.droppableId)]
	const toCategory = everyCategory(menu).find(
		(category) => category.id === destination.droppableId
	)

	to.splice(destination.index, 0, {
		...item,
		menuCategoryId: toCategory?.id ?? null,
		category: toCategory?.name ?? null,
	})

	const withItems = (category: MenuCategory): MenuCategory => ({
		...category,
		menuItems:
			category.id === destination.droppableId
				? to
				: category.id === source.droppableId
					? from
					: category.menuItems,
	})

	return {
		categories: menu.categories.map((category) => ({
			...withItems(category),
			subcategories: category.subcategories?.map(withItems),
		})),
		uncategorised:
			destination.droppableId === UNCATEGORISED
				? to
				: source.droppableId === UNCATEGORISED
					? from
					: menu.uncategorised,
	}
}

/** What a drag saves: the new order of the list it landed in. */
function reorderFor(next: Menu, result: DropResult): MenuReorder {
	const destination = result.destination?.droppableId ?? ""

	if (result.type === "CATEGORY") {
		return {
			type: "categories",
			ids: next.categories.map((category) => category.id),
		}
	}

	if (result.type.startsWith(SUBCATEGORIES)) {
		const parentId = result.type.slice(SUBCATEGORIES.length)

		return {
			type: "categories",
			ids: (
				next.categories.find((category) => category.id === parentId)
					?.subcategories ?? []
			).map((subcategory) => subcategory.id),
		}
	}

	return {
		type: "items",
		menuCategoryId: destination === UNCATEGORISED ? null : destination,
		ids: (destination === UNCATEGORISED
			? next.uncategorised
			: (everyCategory(next).find((category) => category.id === destination)
					?.menuItems ?? [])
		).map((menuItem) => menuItem.id),
	}
}

function ItemList({
	droppableId,
	items,
	onEdit,
	emptyText,
	className,
}: {
	droppableId: string
	items: MenuItem[]
	onEdit: (menuItem: MenuItem) => void
	emptyText: string
	className?: string
}) {
	return (
		<Droppable
			droppableId={droppableId}
			type="ITEM">
			{(provided, snapshot) => (
				<div
					ref={provided.innerRef}
					{...provided.droppableProps}
					className={cn(
						"min-h-12 divide-y rounded-lg transition-colors",
						snapshot.isDraggingOver && "bg-primary/5",
						className
					)}>
					{items.map((menuItem, index) => (
						<Draggable
							key={menuItem.id}
							draggableId={menuItem.id}
							index={index}>
							{(draggable, draggableSnapshot) => (
								<div
									ref={draggable.innerRef}
									{...draggable.draggableProps}>
									<MenuItemRow
										menuItem={menuItem}
										dragHandleProps={draggable.dragHandleProps}
										isDragging={draggableSnapshot.isDragging}
										onEdit={onEdit}
									/>
								</div>
							)}
						</Draggable>
					))}
					{provided.placeholder}
					{items.length === 0 && !snapshot.isDraggingOver && (
						<p className="py-3 text-sm text-muted-foreground">{emptyText}</p>
					)}
				</div>
			)}
		</Droppable>
	)
}

/**
 * A category's subcategories (Rice, Spaghetti under Main course), each with
 * its dishes, dragged into order inside the category's card.
 */
function Subcategories({
	category,
	onAdd,
	onEdit,
}: {
	category: MenuCategory
	onAdd: (menuCategoryId: string) => void
	onEdit: (menuItem: MenuItem) => void
}) {
	const subcategories = category.subcategories ?? []

	if (subcategories.length === 0) {
		return null
	}

	return (
		<Droppable
			droppableId={`${SUBCATEGORIES}${category.id}`}
			type={`${SUBCATEGORIES}${category.id}`}>
			{(provided) => (
				<div
					ref={provided.innerRef}
					{...provided.droppableProps}>
					{subcategories.map((subcategory, index) => (
						<Draggable
							key={subcategory.id}
							draggableId={subcategory.id}
							index={index}>
							{(draggable, snapshot) => (
								<div
									ref={draggable.innerRef}
									{...draggable.draggableProps}
									className="pb-3">
									<div
										className={cn(
											"rounded-lg border bg-muted/30 p-3",
											snapshot.isDragging &&
												"bg-card shadow-lg ring-1 ring-primary/40",
											!subcategory.isAvailable && "opacity-70"
										)}>
										<MenuCategoryHeader
											menuCategory={subcategory}
											dragHandleProps={draggable.dragHandleProps}
											onAdd={onAdd}
										/>
										<ItemList
											droppableId={subcategory.id}
											items={subcategory.menuItems}
											onEdit={onEdit}
											emptyText="Nothing here yet. Drag a dish in or tap Add item."
											className="mt-3 border bg-card px-3"
										/>
									</div>
								</div>
							)}
						</Draggable>
					))}
					{provided.placeholder}
				</div>
			)}
		</Droppable>
	)
}

type Props = {
	kitchenId: string
	kitchens: KitchenOption[]
	onKitchenChange: (kitchenId: string) => void
	/** Opens the add category dialog straight away (after adding a kitchen). */
	startAdding?: boolean
}

/**
 * A kitchen's menu as customers see it: a card per category in order,
 * dishes in order inside them. Everything is dragged into place and edited
 * without leaving the page.
 */
export default function MenuBoard({
	kitchenId,
	kitchens,
	onKitchenChange,
	startAdding = false,
}: Props) {
	const { data: menu, isLoading } = useMenu(kitchenId)
	const reorderMenu = useReorderMenu(kitchenId)
	const [search, setSearch] = useState("")
	const [categoryDialog, setCategoryDialog] = useState<MenuCategoryDialogState>(
		startAdding ? { parent: null } : null
	)
	const [itemDialog, setItemDialog] = useState<MenuItemDialogState>(null)

	const categories = menu?.categories ?? []
	const uncategorised = menu?.uncategorised ?? []
	const allItems = [
		...(menu ? everyCategory(menu) : []).flatMap(
			(category) => category.menuItems
		),
		...uncategorised,
	]
	const addItemTo = (menuCategoryId: string) =>
		setItemDialog({ mode: "create", menuCategoryId })
	const soldOut = allItems.filter((menuItem) => !menuItem.isAvailable).length
	const query = search.trim().toLowerCase()
	const matches = allItems.filter((menuItem) =>
		menuItem.name.toLowerCase().includes(query)
	)

	const edit = (menuItem: MenuItem) => setItemDialog({ mode: "edit", menuItem })

	const onDragEnd = (result: DropResult) => {
		const next = menu && moved(menu, result)

		if (!next) {
			return
		}

		reorderMenu.mutate(
			{ menu: next, change: reorderFor(next, result) },
			{
				onError: (error) =>
					toast.error("Couldn't move that", {
						description: errorMessage(error, "Please try again."),
					}),
			}
		)
	}

	return (
		<div className="space-y-6">
			{/* Total Start */}
			<Card className="overflow-hidden">
				<CardContent className="flex items-center justify-between gap-4">
					<div className="flex gap-8">
						<HeroHeading
							heading="Menu items"
							data={allItems.length}
						/>
						<HeroHeading
							heading="Sold out"
							data={soldOut}
						/>
					</div>
					<HeroIcon icon="UtensilsCrossed" />
				</CardContent>
			</Card>
			{/* Total End */}

			<Card className="overflow-hidden">
				<CardHeader className="pb-4">
					<div className="flex flex-wrap items-center justify-between gap-3">
						<CardTitle>Menu</CardTitle>
						<div className="flex gap-2">
							<Button
								size="sm"
								onClick={() => setCategoryDialog({ parent: null })}>
								<FolderPlus className="size-4" />
								Add category
							</Button>
							<Button
								size="sm"
								onClick={() => setItemDialog({ mode: "create" })}>
								<Plus className="size-4" />
								Add item
							</Button>
						</div>
					</div>
				</CardHeader>
				<CardContent>
					<div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
						{kitchens.length > 1 && (
							<>
								{/* Kitchen Start */}
								<SelectField
									label="Kitchen"
									value={kitchenId}
									onValueChange={onKitchenChange}>
									{kitchens.map((kitchen) => (
										<SelectItem
											key={kitchen.id}
											value={kitchen.id}>
											{kitchen.name}
										</SelectItem>
									))}
								</SelectField>
								{/* Kitchen End */}
							</>
						)}
						{/* Search Start */}
						<Input
							type="search"
							label="Search the menu"
							value={search}
							onChange={(event) => setSearch(event.target.value)}
						/>
						{/* Search End */}
					</div>
				</CardContent>
			</Card>

			{isLoading ? (
				<div className="space-y-4">
					{Array.from({ length: 3 }).map((_, index) => (
						<Skeleton
							key={index}
							className="h-40 w-full rounded-xl"
						/>
					))}
				</div>
			) : query ? (
				<Card>
					<CardContent>
						{matches.length ? (
							<div className="divide-y">
								{matches.map((menuItem) => (
									<MenuItemRow
										key={menuItem.id}
										menuItem={menuItem}
										onEdit={edit}
									/>
								))}
							</div>
						) : (
							<p className="py-8 text-center text-sm text-muted-foreground">
								Nothing on the menu matches "{search.trim()}".
							</p>
						)}
					</CardContent>
				</Card>
			) : allItems.length === 0 && categories.length === 0 ? (
				<Card>
					<CardContent className="space-y-2 py-10 text-center">
						<p className="text-sm text-muted-foreground">
							Nothing on the menu yet. Add a category such as Meals or Drinks,
							then the dishes you sell.
						</p>
					</CardContent>
				</Card>
			) : (
				<DragDropContext onDragEnd={onDragEnd}>
					<Droppable
						droppableId="categories"
						type="CATEGORY">
						{(provided) => (
							<div
								ref={provided.innerRef}
								{...provided.droppableProps}>
								{categories.map((category, index) => (
									<Draggable
										key={category.id}
										draggableId={category.id}
										index={index}>
										{(draggable, snapshot) => (
											// Spacing as padding, not margin, so the drag
											// library measures each card correctly.
											<div
												ref={draggable.innerRef}
												{...draggable.draggableProps}
												className="pb-6">
												<Card
													className={cn(
														"gap-3",
														snapshot.isDragging &&
															"shadow-lg ring-1 ring-primary/40",
														!category.isAvailable && "opacity-70"
													)}>
													<CardHeader>
														<MenuCategoryHeader
															menuCategory={category}
															dragHandleProps={draggable.dragHandleProps}
															onAdd={addItemTo}
															onAddSubcategory={() =>
																setCategoryDialog({ parent: category })
															}
														/>
													</CardHeader>
													<CardContent className="space-y-3">
														<ItemList
															droppableId={category.id}
															items={category.menuItems}
															onEdit={edit}
															emptyText={
																category.subcategories?.length
																	? ""
																	: "Nothing here yet. Drag a dish in or tap Add item."
															}
														/>
														<Subcategories
															category={category}
															onAdd={addItemTo}
															onEdit={edit}
														/>
													</CardContent>
												</Card>
											</div>
										)}
									</Draggable>
								))}
								{provided.placeholder}
							</div>
						)}
					</Droppable>
					{uncategorised.length > 0 && (
						<Card className="gap-3">
							<CardHeader>
								<div className="flex items-center justify-between gap-2">
									<p className="text-sm font-semibold tracking-wide text-muted-foreground uppercase">
										Uncategorised
									</p>
									<Button
										size="sm"
										aria-label="Add item without a category"
										onClick={() => setItemDialog({ mode: "create" })}>
										<Plus className="size-4" />
										<span className="hidden sm:inline">Add item</span>
									</Button>
								</div>
							</CardHeader>
							<CardContent>
								<ItemList
									droppableId={UNCATEGORISED}
									items={uncategorised}
									onEdit={edit}
									emptyText=""
								/>
							</CardContent>
						</Card>
					)}
				</DragDropContext>
			)}

			<MenuCategoryDialog
				state={categoryDialog}
				kitchenId={kitchenId}
				onClose={() => setCategoryDialog(null)}
			/>
			<MenuItemDialog
				state={itemDialog}
				kitchenId={kitchenId}
				categories={categories}
				onClose={() => setItemDialog(null)}
			/>
		</div>
	)
}
