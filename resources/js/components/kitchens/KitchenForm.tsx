import { useState } from "react"
import type { FormEvent } from "react"
import { Clock, Store, Truck } from "lucide-react"
import OpeningHoursField from "@/components/kitchens/OpeningHoursField"
import SectionHeader from "@/components/kitchens/SectionHeader"
import { formatAmount, rawAmount } from "@/components/kitchens/amounts"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Spinner } from "@/components/ui/spinner"
import { Switch } from "@/components/ui/switch"
import { Textarea } from "@/components/ui/textarea"
import type { FieldErrors, Kitchen, KitchenPayload } from "@/queries/kitchens"

type Props = {
	/** The kitchen being edited; leave out to add one. */
	kitchen?: Kitchen
	submitText: string
	submittingText: string
	submitting: boolean
	errors: FieldErrors
	onSubmit: (payload: KitchenPayload) => void
}

/** Name, where it is, how customers reach it and what delivery costs. */
export default function KitchenForm({
	kitchen,
	submitText,
	submittingText,
	submitting,
	errors,
	onSubmit,
}: Props) {
	const [name, setName] = useState(kitchen?.name ?? "")
	const [location, setLocation] = useState(kitchen?.location ?? "")
	const [phone, setPhone] = useState(kitchen?.phone ?? "")
	const [description, setDescription] = useState(kitchen?.description ?? "")
	const [deliveryFee, setDeliveryFee] = useState(
		String(kitchen?.deliveryFee ?? "0")
	)
	const [isOpen, setIsOpen] = useState(kitchen?.isOpen ?? true)
	const [openingHours, setOpeningHours] = useState(
		kitchen?.openingHours ?? null
	)

	const onFormSubmit = (event: FormEvent) => {
		event.preventDefault()

		onSubmit({
			name: name.trim(),
			location: location.trim(),
			phone: phone.trim(),
			description,
			deliveryFee: Number(deliveryFee || 0),
			isOpen,
			openingHours,
		})
	}

	return (
		<form
			onSubmit={onFormSubmit}
			className="space-y-6">
			<div className="space-y-4">
				<SectionHeader
					icon={Store}
					title="Kitchen"
				/>
				<div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
					{/* Name Start */}
					<Input
						label="Name"
						value={name}
						onChange={(event) => setName(event.target.value)}
						error={errors.name}
						helperText="Customers see this on your menu."
						required
					/>
					{/* Name End */}
					{/* Phone Start */}
					<Input
						label="Phone"
						type="tel"
						inputMode="tel"
						value={phone}
						onChange={(event) => setPhone(event.target.value)}
						error={errors.phone}
						helperText="For customers with questions about an order."
						required
					/>
					{/* Phone End */}
				</div>
				{/* Location Start */}
				<Input
					label="Location"
					value={location}
					onChange={(event) => setLocation(event.target.value)}
					error={errors.location}
					helperText="The estate or building you deliver in, e.g. Block C, Kileleshwa Gardens."
					required
				/>
				{/* Location End */}
				{/* Description Start */}
				<Textarea
					label="Description"
					value={description}
					rows={3}
					onChange={(event) => setDescription(event.target.value)}
					error={errors.description}
					helperText="Opening hours, specialities, anything customers should know."
				/>
				{/* Description End */}
			</div>

			<div className="space-y-4">
				<SectionHeader
					icon={Truck}
					title="Orders"
				/>
				<div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
					{/* Delivery Fee Start */}
					<Input
						label="Delivery fee (KES)"
						inputMode="decimal"
						value={formatAmount(deliveryFee)}
						onChange={(event) => setDeliveryFee(rawAmount(event.target.value))}
						error={errors.deliveryFee}
						helperText="Added to every order. 0 for free delivery."
					/>
					{/* Delivery Fee End */}
					<div className="flex items-center justify-between gap-4 rounded-lg border p-3">
						<div>
							<Label htmlFor="kitchen-is-open">Taking orders</Label>
							<p className="text-xs text-muted-foreground">
								Turn off when you're closed or sold out.
							</p>
						</div>
						{/* Is Open Start */}
						<Switch
							id="kitchen-is-open"
							checked={isOpen}
							onCheckedChange={setIsOpen}
						/>
						{/* Is Open End */}
					</div>
				</div>
			</div>

			<div className="space-y-4">
				<SectionHeader
					icon={Clock}
					title="Opening hours"
				/>
				<OpeningHoursField
					value={openingHours}
					onChange={setOpeningHours}
					errors={errors}
				/>
			</div>

			<div className="flex justify-end">
				<Button
					type="submit"
					className="w-full sm:w-auto"
					disabled={
						submitting || !name.trim() || !location.trim() || !phone.trim()
					}>
					{submitting ? submittingText : submitText}
					{submitting && <Spinner />}
				</Button>
			</div>
		</form>
	)
}
