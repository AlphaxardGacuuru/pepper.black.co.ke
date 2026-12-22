import { useState } from "react"
import { useNavigate } from "@tanstack/react-router"
import { ArrowLeft } from "lucide-react"
import StoreForm from "@/components/stores/StoreForm"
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
	useCreateStore,
	type FieldErrors,
	type StorePayload,
} from "@/queries/stores"

export default function StoresCreatePage() {
	const navigate = useNavigate()
	const { setSelectedStoreId } = useApp()
	const createStore = useCreateStore()
	const [errors, setErrors] = useState<FieldErrors>({})

	const onSubmit = (payload: StorePayload) => {
		setErrors({})

		createStore.mutate(payload, {
			onSuccess: (response) => {
				toast.success(response.message, {
					description: "Now add your first menu category.",
				})
				setSelectedStoreId(response.data.id)
				navigate({ href: `/admin/menu?storeId=${response.data.id}&add=1` })
			},
			onError: (error) => {
				setErrors(fieldErrors(error))
				toast.error("Couldn't add the store", {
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
						<CardTitle>Add Store</CardTitle>
						<CardDescription className="mt-1">
							You'll get a link to share with customers. They order from it and
							you see the orders here.
						</CardDescription>
					</div>
					<Link
						href="/admin/stores"
						variant="outline"
						size="sm"
						icon={<ArrowLeft className="size-4" />}
						text="Back to stores"
					/>
				</div>
			</CardHeader>
			<CardContent>
				<StoreForm
					submitText="Add store"
					submittingText="Adding..."
					submitting={createStore.isPending}
					errors={errors}
					onSubmit={onSubmit}
				/>
			</CardContent>
		</Card>
	)
}

StoresCreatePage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Stores", href: "/admin/stores" },
		{ title: "Add Store", href: "" },
	],
}
