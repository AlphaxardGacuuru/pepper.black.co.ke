import { useState } from "react"
import { useNavigate } from "@tanstack/react-router"
import { ArrowLeft } from "lucide-react"
import KitchenForm from "@/components/kitchens/KitchenForm"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import toast from "@/lib/toast"
import {
	errorMessage,
	fieldErrors,
	useKitchen,
	useUpdateKitchen,
	type FieldErrors,
	type KitchenPayload,
} from "@/queries/kitchens"

export default function KitchensEditPage({ id }: { id: string }) {
	const navigate = useNavigate()
	const { data: kitchen, isLoading, isError } = useKitchen(id)
	const updateKitchen = useUpdateKitchen(id)
	const [errors, setErrors] = useState<FieldErrors>({})

	const onSubmit = (payload: KitchenPayload) => {
		setErrors({})

		updateKitchen.mutate(payload, {
			onSuccess: (response) => {
				toast.success(response.message)
				navigate({ to: "/admin/kitchens" })
			},
			onError: (error) => {
				setErrors(fieldErrors(error))
				toast.error("Couldn't save the kitchen", {
					description: errorMessage(error, "Please try again."),
				})
			},
		})
	}

	if (isError) {
		return (
			<Card>
				<CardContent className="py-10 text-center text-muted-foreground">
					This kitchen couldn't be loaded. It may have been deleted.
				</CardContent>
			</Card>
		)
	}

	return (
		<Card className="overflow-hidden">
			<CardHeader className="pb-4">
				<div className="flex flex-wrap items-center justify-between gap-3">
					<CardTitle>Edit {kitchen?.name ?? "Kitchen"}</CardTitle>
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
				{isLoading || !kitchen ? (
					<Skeleton className="h-96 w-full" />
				) : (
					<KitchenForm
						kitchen={kitchen}
						submitText="Save changes"
						submittingText="Saving..."
						submitting={updateKitchen.isPending}
						errors={errors}
						onSubmit={onSubmit}
					/>
				)}
			</CardContent>
		</Card>
	)
}

KitchensEditPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Kitchens", href: "/admin/kitchens" },
		{ title: "Edit Kitchen", href: "" },
	],
}
