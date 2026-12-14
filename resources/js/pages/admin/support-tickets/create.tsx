import { useState, type FormEvent } from "react"
import { useNavigate } from "@tanstack/react-router"
import { ArrowLeft, Send } from "lucide-react"
import TicketAttachmentUploader from "@/components/support-tickets/TicketAttachmentUploader"
import { Button } from "@/components/ui/button"
import {
	Card,
	CardContent,
	CardDescription,
	CardHeader,
	CardTitle,
} from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Link } from "@/components/ui/link"
import { SelectField, SelectItem } from "@/components/ui/select"
import { Spinner } from "@/components/ui/spinner"
import { Textarea } from "@/components/ui/textarea"
import toast from "@/lib/toast"
import {
	errorMessage,
	fieldErrors,
	useKitchenOptions,
	type FieldErrors,
} from "@/queries/kitchens"
import {
	TICKET_CATEGORIES,
	TICKET_PRIORITIES,
	ticketLabel,
	useCreateSupportTicket,
} from "@/queries/support-tickets"

const BACK_HREF = "/admin/support-tickets"

/** A kitchen owner or staff member asks Black for help, with attachments. */
export default function SupportTicketsCreatePage() {
	const navigate = useNavigate()
	const createTicket = useCreateSupportTicket()
	const { data: kitchens = [] } = useKitchenOptions()

	const [kitchenId, setKitchenId] = useState("")
	const [category, setCategory] = useState("")
	const [subject, setSubject] = useState("")
	const [priority, setPriority] = useState("")
	const [description, setDescription] = useState("")
	const [temporaryUploadIds, setTemporaryUploadIds] = useState<number[]>([])
	const [uploading, setUploading] = useState(false)
	const [errors, setErrors] = useState<FieldErrors>({})

	const onSubmit = (event: FormEvent<HTMLFormElement>) => {
		event.preventDefault()
		setErrors({})

		createTicket.mutate(
			{
				kitchenId: kitchenId || undefined,
				category,
				subject,
				priority: priority || undefined,
				description: description || undefined,
				temporaryUploadIds,
			},
			{
				onSuccess: (response) => {
					toast.success(response.message)
					navigate({ href: `${BACK_HREF}/${response.data.id}/show` })
				},
				onError: (error) => {
					setErrors(fieldErrors(error))
					toast.error("Couldn't submit the ticket", {
						description: errorMessage(error, "Please try again."),
					})
				},
			}
		)
	}

	return (
		<Card className="mx-auto max-w-2xl overflow-hidden">
			<CardHeader className="pb-4">
				<div className="flex flex-wrap items-center justify-between gap-3">
					<div>
						<CardTitle>New support ticket</CardTitle>
						<CardDescription className="mt-1">
							Tell the Black Pepper team what's wrong and we'll follow up.
						</CardDescription>
					</div>
					<Link
						href={BACK_HREF}
						variant="outline"
						size="sm"
						icon={<ArrowLeft className="size-4" />}
						text="Back to tickets"
					/>
				</div>
			</CardHeader>
			<CardContent>
				<form
					className="space-y-4"
					onSubmit={onSubmit}>
					<div className="grid gap-4 sm:grid-cols-2">
						{/* Category Start */}
						<SelectField
							label="Category"
							value={category}
							placeholder="Select category"
							onValueChange={setCategory}
							error={errors.category}>
							{TICKET_CATEGORIES.map((option) => (
								<SelectItem
									key={option}
									value={option}>
									{ticketLabel(option)}
								</SelectItem>
							))}
						</SelectField>
						{/* Category End */}
						{/* Priority Start */}
						<SelectField
							label="Priority (optional)"
							value={priority}
							placeholder="Select priority"
							onValueChange={setPriority}
							error={errors.priority}>
							{TICKET_PRIORITIES.map((option) => (
								<SelectItem
									key={option}
									value={option}>
									{ticketLabel(option)}
								</SelectItem>
							))}
						</SelectField>
						{/* Priority End */}
					</div>

					{kitchens.length > 0 && (
						<>
							{/* Kitchen Start */}
							<SelectField
								label="Kitchen (optional)"
								value={kitchenId}
								placeholder="Which kitchen is this about?"
								onValueChange={setKitchenId}
								error={errors.kitchenId}>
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

					{/* Subject Start */}
					<Input
						label="Subject"
						placeholder="Brief summary of your issue"
						value={subject}
						onChange={(event) => setSubject(event.target.value)}
						maxLength={255}
						required
						error={errors.subject}
					/>
					{/* Subject End */}

					{/* Description Start */}
					<Textarea
						label="Description"
						placeholder="Describe the issue in detail"
						value={description}
						onChange={(event) => setDescription(event.target.value)}
						error={errors.description}
					/>
					{/* Description End */}

					<div className="space-y-2">
						<p className="text-sm font-medium">Attachments</p>
						{/* Attachments Start */}
						<TicketAttachmentUploader
							onChange={setTemporaryUploadIds}
							onBusyChange={setUploading}
						/>
						{/* Attachments End */}
					</div>

					<div className="flex justify-end">
						<Button
							type="submit"
							disabled={
								!category ||
								subject.trim() === "" ||
								uploading ||
								createTicket.isPending
							}>
							{createTicket.isPending ? (
								<Spinner />
							) : (
								<Send className="size-4" />
							)}
							Submit ticket
						</Button>
					</div>
				</form>
			</CardContent>
		</Card>
	)
}

SupportTicketsCreatePage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Support Tickets", href: BACK_HREF },
		{ title: "New ticket", href: `${BACK_HREF}/create` },
	],
}
