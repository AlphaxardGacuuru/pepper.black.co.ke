import { useState } from "react"
import type { FormEvent } from "react"
import { Trash2 } from "lucide-react"
import { formatAmount, rawAmount } from "@/components/kitchens/amounts"
import PhotoCredit from "@/components/menu/PhotoCredit"
import PhotoSuggestions from "@/components/menu/PhotoSuggestions"
import { Button } from "@/components/ui/button"
import FileUploader from "@/components/ui/file-uploader"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { SelectField, SelectItem } from "@/components/ui/select"
import { Spinner } from "@/components/ui/spinner"
import { Switch } from "@/components/ui/switch"
import { Textarea } from "@/components/ui/textarea"
import type { FieldErrors } from "@/queries/kitchens"
import type {
	MenuCategory,
	MenuItem,
	MenuItemPayload,
	PhotoSuggestionResults,
	SuggestedPhoto,
} from "@/queries/menu-items"

/** The selects' value for "none" (an item's value can't be empty). */
const NONE = "__none__"

/**
 * The category and sub category a category id stands for: Main course and
 * Rice for Rice's id, Main course and none for Main course's.
 */
function placement(
	categories: MenuCategory[],
	id: string | null | undefined
): { categoryId: string | null; subcategoryId: string | null } {
	const category = categories.find(
		(category) =>
			category.id === id ||
			category.subcategories?.some((subcategory) => subcategory.id === id)
	)

	return {
		categoryId: category?.id ?? null,
		subcategoryId: category && category.id !== id ? (id ?? null) : null,
	}
}

type Props = {
	/** The item being edited; leave out to add one. */
	menuItem?: MenuItem
	kitchenId: string
	/** The kitchen's categories, each with its sub categories, in menu order. */
	categories: MenuCategory[]
	/** The category or sub category a new item goes in, when added from one. */
	defaultCategoryId?: string | null
	submitting: boolean
	errors: FieldErrors
	/** `addAnother` is true when the owner wants the form back empty. */
	onSubmit: (payload: MenuItemPayload, addAnother: boolean) => void
}

/** What a dish is called, what it costs, its photo and whether it's on today. */
export default function MenuItemForm({
	menuItem,
	kitchenId,
	categories,
	defaultCategoryId,
	submitting,
	errors,
	onSubmit,
}: Props) {
	const [name, setName] = useState(menuItem?.name ?? "")
	const initial = placement(
		categories,
		menuItem ? menuItem.menuCategoryId : defaultCategoryId
	)
	const [categoryId, setCategoryId] = useState(initial.categoryId)
	const [subcategoryId, setSubcategoryId] = useState(initial.subcategoryId)
	const category = categories.find((category) => category.id === categoryId)
	const subcategories = category?.subcategories ?? []
	const [description, setDescription] = useState(menuItem?.description ?? "")
	const [price, setPrice] = useState(String(menuItem?.price ?? ""))
	const [isAvailable, setIsAvailable] = useState(menuItem?.isAvailable ?? true)
	const [keepImage, setKeepImage] = useState(!!menuItem?.image)
	const [imageUploadId, setImageUploadId] = useState<number | null>(null)
	// The photo picked from the AI's suggestions, used when the item's saved.
	const [pickedPhoto, setPickedPhoto] = useState<SuggestedPhoto | null>(null)
	const [photoSuggestions, setPhotoSuggestions] =
		useState<PhotoSuggestionResults | null>(null)
	const [uploading, setUploading] = useState(false)

	const payload = (): MenuItemPayload => ({
		kitchenId,
		name: name.trim(),
		menuCategoryId: subcategoryId ?? categoryId,
		description,
		price: Number(price || 0),
		isAvailable,
		imageUploadId: pickedPhoto ? null : imageUploadId,
		suggestedPhotoId: pickedPhoto?.id ?? null,
		removeImage:
			!!menuItem?.image && !keepImage && !imageUploadId && !pickedPhoto,
	})

	const onFormSubmit = (event: FormEvent) => {
		event.preventDefault()
		onSubmit(payload(), false)
	}

	const disabled = submitting || uploading || !name.trim() || !price

	return (
		<form
			onSubmit={onFormSubmit}
			className="space-y-4">
			<div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
				{/* Name Start */}
				<Input
					label="Name (e.g. Pilau)"
					value={name}
					onChange={(event) => setName(event.target.value)}
					error={errors.name}
					autoFocus={!menuItem}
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
			<SelectField
				label="Category"
				value={categoryId ?? NONE}
				onValueChange={(value) => {
					setCategoryId(value === NONE ? null : value)
					setSubcategoryId(null)
				}}
				error={errors.menuCategoryId}
				helperText={
					categories.length
						? undefined
						: "Add categories with the Add category button."
				}>
				<SelectItem value={NONE}>No category</SelectItem>
				{categories.map((category) => (
					<SelectItem
						key={category.id}
						value={category.id}>
						{category.name}
					</SelectItem>
				))}
			</SelectField>
			{/* Category End */}
			{/* Sub Category Start */}
			<SelectField
				label="Sub category (e.g. Rice, for Rice · Beef)"
				value={subcategoryId ?? NONE}
				onValueChange={(value) =>
					setSubcategoryId(value === NONE ? null : value)
				}
				disabled={subcategories.length === 0}
				helperText={
					subcategories.length
						? undefined
						: categoryId
							? "This category has no sub categories. Add one with its Add sub category button."
							: "Pick a category first."
				}>
				<SelectItem value={NONE}>None</SelectItem>
				{subcategories.map((subcategory) => (
					<SelectItem
						key={subcategory.id}
						value={subcategory.id}>
						{subcategory.name}
					</SelectItem>
				))}
			</SelectField>
			{/* Sub Category End */}
			{/* Description Start */}
			<Textarea
				label="Description"
				value={description}
				rows={2}
				onChange={(event) => setDescription(event.target.value)}
				error={errors.description}
				helperText="What comes with it, portion size..."
			/>
			{/* Description End */}
			{/* Image Start */}
			<div className="space-y-2">
				<Label>Photo (optional)</Label>
				{pickedPhoto || (keepImage && menuItem?.image) ? (
					<div className="flex items-center gap-3">
						<img
							src={pickedPhoto?.thumbnail ?? menuItem?.image ?? ""}
							alt={name}
							className="size-20 rounded-lg object-cover"
						/>
						<Button
							type="button"
							variant="destructive"
							size="sm"
							onClick={() => {
								setPickedPhoto(null)
								setImageUploadId(null)
								setKeepImage(false)
							}}>
							<Trash2 className="size-4" />
							Remove photo
						</Button>
						<PhotoCredit
							credit={
								pickedPhoto
									? {
											name: pickedPhoto.photographer,
											url: "https://unsplash.com",
										}
									: menuItem?.imageCredit
							}
						/>
					</div>
				) : (
					<>
						<PhotoSuggestions
							dish={{
								name,
								category: category?.name,
								subcategory: subcategories.find(
									(subcategory) => subcategory.id === subcategoryId
								)?.name,
								description,
							}}
							results={photoSuggestions}
							onResults={setPhotoSuggestions}
							onPicked={(photo) => {
								setPickedPhoto(photo)
								setKeepImage(false)
							}}
						/>
						<FileUploader
							imagesOnly
							maxFiles={1}
							labelIdle='Or drop your own photo, or <span class="filepond--label-action">Browse</span>'
							onChange={(ids) => setImageUploadId(ids[0] ?? null)}
							onBusyChange={setUploading}
						/>
					</>
				)}
				{errors.imageUploadId && (
					<p className="text-xs text-destructive">{errors.imageUploadId}</p>
				)}
				<p className="text-xs text-muted-foreground">
					Dishes with a photo sell better.
				</p>
			</div>
			{/* Image End */}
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

			<div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
				{!menuItem && (
					<Button
						type="button"
						disabled={disabled}
						onClick={() => onSubmit(payload(), true)}>
						Save and add another
					</Button>
				)}
				<Button
					type="submit"
					disabled={disabled}>
					{submitting ? "Saving..." : menuItem ? "Save changes" : "Save"}
					{submitting && <Spinner />}
				</Button>
			</div>
		</form>
	)
}
