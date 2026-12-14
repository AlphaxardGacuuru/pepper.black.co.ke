import { useState } from "react"
import type { FormEvent } from "react"
import { Button } from "@/components/ui/button"
import { SelectField, SelectItem } from "@/components/ui/select"
import { Spinner } from "@/components/ui/spinner"
import toast from "@/lib/toast"
import {
	errorMessage,
	fieldErrors,
	type FieldErrors,
} from "@/queries/kitchens"
import {
	ticketLabel,
	useUpdateSupportTicket,
	type SupportTicket,
	type SupportTicketOptions,
} from "@/queries/support-tickets"

/** Status, priority and category, as Black support updates them. */
export default function TicketUpdateForm({
	ticket,
	options,
}: {
	ticket: SupportTicket
	options: SupportTicketOptions
}) {
	const [status, setStatus] = useState(ticket.status)
	const [priority, setPriority] = useState(ticket.priority ?? "")
	const [category, setCategory] = useState(ticket.category)
	const [errors, setErrors] = useState<FieldErrors>({})
	const updateTicket = useUpdateSupportTicket(ticket.id)

	const changed =
		status !== ticket.status ||
		priority !== (ticket.priority ?? "") ||
		category !== ticket.category

	const onSubmit = (event: FormEvent) => {
		event.preventDefault()
		setErrors({})

		updateTicket.mutate(
			{ status, priority: priority || null, category },
			{
				onSuccess: (response) => toast.success(response.message),
				onError: (error) => {
					setErrors(fieldErrors(error))
					toast.error(`Couldn't update ${ticket.number}`, {
						description: errorMessage(error, "Please try again."),
					})
				},
			}
		)
	}

	return (
		<form
			onSubmit={onSubmit}
			className="space-y-4">
			{/* Status Start */}
			<SelectField
				label="Status"
				value={status}
				onValueChange={setStatus}
				error={errors.status}>
				{options.statuses.map((option) => (
					<SelectItem
						key={option}
						value={option}>
						{ticketLabel(option)}
					</SelectItem>
				))}
			</SelectField>
			{/* Status End */}
			{/* Priority Start */}
			<SelectField
				label="Priority"
				value={priority}
				placeholder="Select priority"
				onValueChange={setPriority}
				error={errors.priority}>
				{options.priorities.map((option) => (
					<SelectItem
						key={option}
						value={option}>
						{ticketLabel(option)}
					</SelectItem>
				))}
			</SelectField>
			{/* Priority End */}
			{/* Category Start */}
			<SelectField
				label="Category"
				value={category}
				onValueChange={setCategory}
				error={errors.category}>
				{options.categories.map((option) => (
					<SelectItem
						key={option}
						value={option}>
						{ticketLabel(option)}
					</SelectItem>
				))}
			</SelectField>
			{/* Category End */}
			<Button
				type="submit"
				className="w-full"
				disabled={!changed || updateTicket.isPending}>
				Update ticket
				{updateTicket.isPending && <Spinner />}
			</Button>
		</form>
	)
}
