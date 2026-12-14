import { useState } from "react"
import { Pencil, Plus } from "lucide-react"
import ConfirmButton from "@/components/kitchens/ConfirmButton"
import { kes } from "@/components/kitchens/amounts"
import HeroHeading from "@/components/hero-heading"
import HeroIcon from "@/components/hero-icon"
import { useDebouncedValue } from "@/components/super/use-debounced-value"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { Switch } from "@/components/ui/switch"
import toast from "@/lib/toast"
import { errorMessage } from "@/queries/kitchens"
import {
	useDeleteMenuItem,
	useMenuItems,
	useUpdateMenuItem,
	type MenuItem,
} from "@/queries/menu-items"

function MenuItemRow({
	menuItem,
	showKitchen,
}: {
	menuItem: MenuItem
	showKitchen: boolean
}) {
	const updateMenuItem = useUpdateMenuItem()
	const deleteMenuItem = useDeleteMenuItem()

	return (
		<div className="flex items-center gap-3 py-3">
			<div className="min-w-0 flex-1">
				<p
					className={
						menuItem.isAvailable
							? "font-medium"
							: "font-medium text-muted-foreground line-through"
					}>
					{menuItem.name}
				</p>
				<p className="truncate text-xs text-muted-foreground">
					{[showKitchen ? menuItem.kitchenName : null, menuItem.description]
						.filter(Boolean)
						.join(" · ") || " "}
				</p>
			</div>
			<span className="whitespace-nowrap text-sm font-semibold tabular-nums">
				{kes(menuItem.price)}
			</span>
			<Switch
				aria-label={`${menuItem.name} available`}
				checked={menuItem.isAvailable}
				disabled={updateMenuItem.isPending}
				onCheckedChange={(isAvailable) =>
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
				}
			/>
			<Link
				href={`/admin/menu/${menuItem.id}/edit`}
				variant="ghost"
				size="icon"
				aria-label={`Edit ${menuItem.name}`}
				icon={<Pencil className="size-4" />}
			/>
			<ConfirmButton
				title={`Remove ${menuItem.name}?`}
				description="Past orders keep it. To hide it for a while, switch it off instead."
				confirmText="Remove"
				size="sm"
				variant="outline"
				disabled={deleteMenuItem.isPending}
				onConfirm={() =>
					deleteMenuItem.mutate(menuItem.id, {
						onSuccess: (response) => toast.success(response.message),
						onError: (error) =>
							toast.error(`Couldn't remove ${menuItem.name}`, {
								description: errorMessage(error, "Please try again."),
							}),
					})
				}>
				Remove
			</ConfirmButton>
		</div>
	)
}

/** The menu grouped by category, with a sold-out switch on every item. */
export default function MenuItemList({ kitchenId }: { kitchenId?: string }) {
	const [searchQuery, setSearchQuery] = useState("")
	const search = useDebouncedValue(searchQuery)

	const { data: menuItems, isLoading } = useMenuItems({
		kitchenId,
		search,
		perPage: 100,
	})

	const categories = Object.entries(
		(menuItems?.data ?? []).reduce<Record<string, MenuItem[]>>(
			(groups, menuItem) => ({
				...groups,
				[menuItem.category ?? "Other"]: [
					...(groups[menuItem.category ?? "Other"] ?? []),
					menuItem,
				],
			}),
			{}
		)
	)

	const kitchenCount = new Set(
		(menuItems?.data ?? []).map((menuItem) => menuItem.kitchenId)
	).size

	return (
		<div className="space-y-6">
			{/* Total Start */}
			<Card className="overflow-hidden">
				<CardContent className="flex items-center justify-between gap-4">
					<HeroHeading
						heading="Menu items"
						data={menuItems?.meta.total}
					/>
					<HeroIcon icon="UtensilsCrossed" />
				</CardContent>
			</Card>
			{/* Total End */}

			<Card className="overflow-hidden">
				<CardHeader className="pb-4">
					<div className="flex flex-wrap items-center justify-between gap-3">
						<CardTitle>Menu</CardTitle>
						<Link
							href="/admin/menu/create"
							variant="solid"
							size="sm"
							icon={<Plus className="size-4" />}
							text="Add item"
						/>
					</div>
				</CardHeader>
				<CardContent className="space-y-4">
					{/* Search Start */}
					<Input
						type="search"
						label="Search the menu"
						value={searchQuery}
						onChange={(event) => setSearchQuery(event.target.value)}
					/>
					{/* Search End */}

					{isLoading ? (
						<div className="space-y-2">
							{Array.from({ length: 5 }).map((_, index) => (
								<Skeleton
									key={index}
									className="h-12 w-full"
								/>
							))}
						</div>
					) : categories.length === 0 ? (
						<p className="py-8 text-center text-sm text-muted-foreground">
							Nothing on the menu yet. Add the dishes and drinks you sell.
						</p>
					) : (
						categories.map(([category, items]) => (
							<div key={category}>
								<p className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
									{category}
								</p>
								<div className="divide-y">
									{items.map((menuItem) => (
										<MenuItemRow
											key={menuItem.id}
											menuItem={menuItem}
											showKitchen={kitchenCount > 1}
										/>
									))}
								</div>
							</div>
						))
					)}
				</CardContent>
			</Card>
		</div>
	)
}
