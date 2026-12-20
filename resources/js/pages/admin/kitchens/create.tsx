import { useState } from "react"
import { useNavigate } from "@tanstack/react-router"
import { ArrowLeft } from "lucide-react"
import KitchenForm from "@/components/kitchens/KitchenForm"
import {
	Card,
	CardContent,
	CardDescription,
	CardHeader,
	CardTitle,
} from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { useApp } from "@/contexts/AppContext"
import toast from "@/lib/toast"
import {
	errorMessage,
	fieldErrors,
	useCreateKitchen,
	type FieldErrors,
	type KitchenPayload,
} from "@/queries/kitchens"

export default function KitchensCreatePage() {
	const navigate = useNavigate()
	const { setSelectedKitchenId } = useApp()
	const createKitchen = useCreateKitchen()
	const [errors, setErrors] = useState<FieldErrors>({})

	const onSubmit = (payload: KitchenPayload) => {
		setErrors({})

		createKitchen.mutate(payload, {
			onSuccess: (response) => {
				toast.success(response.message, {
					description: "Now add your first menu category.",
				})
				setSelectedKitchenId(response.data.id)
				navigate({ href: `/admin/menu?kitchenId=${response.data.id}&add=1` })
			},
			onError: (error) => {
				setErrors(fieldErrors(error))
				toast.error("Couldn't add the kitchen", {
					description: errorMessage(error, "Please try again."),
				})
			},
		})
	}

	return (
		<Card className="overflow-hidden">
			<CardHeader className="pb-4">
				<div className="flex flex-wrap items-center justify-between gap-3">
					<div>
						<CardTitle>Add Kitchen</CardTitle>
						<CardDescription className="mt-1">
							You'll get a link to share with customers. They order from it
							and you see the orders here.
						</CardDescription>
					</div>
					<Link
						href="/admin/kitchens"
						variant="outline"
						size="sm"
						icon={<ArrowLeft className="size-4" />}
						text="Back to kitchens"
					/>
				</div>
			</CardHeader>
			<CardContent>
				<KitchenForm
					submitText="Add kitchen"
					submittingText="Adding..."
					submitting={createKitchen.isPending}
					errors={errors}
					onSubmit={onSubmit}
				/>
			</CardContent>
		</Card>
	)
}

KitchensCreatePage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Kitchens", href: "/admin/kitchens" },
		{ title: "Add Kitchen", href: "" },
	],
}
