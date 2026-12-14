import { useState } from "react"
import type { FormEvent } from "react"
import { UtensilsCrossed } from "lucide-react"
import SectionHeader from "@/components/kitchens/SectionHeader"
import { formatAmount, rawAmount } from "@/components/kitchens/amounts"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { SelectField, SelectItem } from "@/components/ui/select"
import { Spinner } from "@/components/ui/spinner"
import { Switch } from "@/components/ui/switch"
import { Textarea } from "@/components/ui/textarea"
import type { FieldErrors, KitchenOption } from "@/queries/kitchens"
import type { MenuItem, MenuItemPayload } from "@/queries/menu-items"

type Props = {
	/** The item being edited; leave out to add one. */
	menuItem?: MenuItem
	kitchens: KitchenOption[]
	/** The kitchen a new item goes on, when one is picked already. */
	defaultKitchenId?: string
	submitText: string
	submittingText: string
	submitting: boolean
	errors: FieldErrors
	onSubmit: (payload: MenuItemPayload) => void
}

/** What a dish is called, what it costs and whether it's on today. */
export default function MenuItemForm({
	menuItem,
	kitchens,
	defaultKitchenId,
	submitText,
	submittingText,
	submitting,
	errors,
	onSubmit,
}: Props) {
	const [kitchenId, setKitchenId] = useState(
		menuItem?.kitchenId ??
			defaultKitchenId ??
			(kitchens.length === 1 ? kitchens[0].id : "")
	)
	const [name, setName] = useState(menuItem?.name ?? "")
	const [category, setCategory] = useState(menuItem?.category ?? "")
	const [description, setDescription] = useState(menuItem?.description ?? "")
	const [price, setPrice] = useState(String(menuItem?.price ?? ""))
	const [isAvailable, setIsAvailable] = useState(menuItem?.isAvailable ?? true)

	const onFormSubmit = (event: FormEvent) => {
		event.preventDefault()

		onSubmit({
			kitchenId,
			name: name.trim(),
			category: category.trim(),
			description,
			price: Number(price || 0),
			isAvailable,
		})
	}

	return (
		<form
			onSubmit={onFormSubmit}
			className="space-y-6">
			<div className="space-y-4">
				<SectionHeader
					icon={UtensilsCrossed}
					title="Menu item"
				/>
				{!menuItem && kitchens.length > 1 && (
					<>
						{/* Kitchen Start */}
						<SelectField
							label="Kitchen"
							value={kitchenId}
							placeholder="Select kitchen"
							onValueChange={setKitchenId}
							error={errors.kitchenId}
							required>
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
				<div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
					{/* Name Start */}
					<Input
						label="Name"
						value={name}
						onChange={(event) => setName(event.target.value)}
						error={errors.name}
						placeholder="e.g. Pilau"
						required
					/>
					{/* Name End */}
					{/* Price Start */}
					<Input
						label="Price (KES)"
						inputMode="decimal"
						value={formatAmount(price)}
						onChange={(event) => setPrice(rawAmount(event.target.value))}
						error={errors.price}
						required
					/>
					{/* Price End */}
				</div>
				{/* Category Start */}
				<Input
					label="Category"
					value={category}
					onChange={(event) => setCategory(event.target.value)}
					error={errors.category}
					placeholder="e.g. Meals, Snacks, Drinks"
					helperText="Items with the same category are grouped on your menu."
				/>
				{/* Category End */}
				{/* Description Start */}
				<Textarea
					label="Description"
					value={description}
					rows={3}
					onChange={(event) => setDescription(event.target.value)}
					error={errors.description}
					helperText="What comes with it, portion size..."
				/>
				{/* Description End */}
				<div className="flex items-center justify-between gap-4 rounded-lg border p-3">
					<div>
						<Label htmlFor="menu-item-is-available">Available</Label>
						<p className="text-xs text-muted-foreground">
							Customers only see available items.
						</p>
					</div>
					{/* Is Available Start */}
					<Switch
						id="menu-item-is-available"
						checked={isAvailable}
						onCheckedChange={setIsAvailable}
					/>
					{/* Is Available End */}
				</div>
			</div>

			<div className="flex justify-end">
				<Button
					type="submit"
					className="w-full sm:w-auto"
					disabled={submitting || !name.trim() || !price || !kitchenId}>
					{submitting ? submittingText : submitText}
					{submitting && <Spinner />}
				</Button>
			</div>
		</form>
	)
}
