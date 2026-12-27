import { useState } from "react"
import { useNavigate } from "@tanstack/react-router"
import { ArrowLeft } from "lucide-react"
import StoreForm from "@/components/stores/StoreForm"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import toast from "@/lib/toast"
import {
	errorMessage,
	fieldErrors,
	useStore,
	useUpdateStore,
	type FieldErrors,
	type StorePayload,
} from "@/queries/stores"

export default function StoresEditPage({ id }: { id: string }) {
	const navigate = useNavigate()
	const { data: cachedStore, isFetchedAfterMount, isError } = useStore(id)
	// The form copies its values once, so it waits for this visit's data
	// rather than starting from a cached copy that may predate the last save.
	const store = isFetchedAfterMount ? cachedStore : undefined
	const updateStore = useUpdateStore(id)
	const [errors, setErrors] = useState<FieldErrors>({})

	const onSubmit = (payload: StorePayload) => {
		setErrors({})

		updateStore.mutate(payload, {
			onSuccess: (response) => {
				toast.success(response.message)
				navigate({ to: "/admin/stores" })
			},
			onError: (error) => {
				setErrors(fieldErrors(error))
				toast.error("Couldn't save the store", {
					description: errorMessage(error, "Please try again."),
				})
			},
		})
	}

	if (isError) {
		return (
			<Card>
				<CardContent className="py-10 text-center text-muted-foreground">
					This store couldn't be loaded. It may have been deleted.
				</CardContent>
			</Card>
		)
	}

	return (
		<Card className="overflow-hidden">
			<CardHeader className="pb-4">
				<div className="flex flex-wrap items-center justify-between gap-3">
					<CardTitle>Edit {store?.name ?? "Store"}</CardTitle>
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
				{!store ? (
					<Skeleton className="h-96 w-full" />
				) : (
					<StoreForm
						key={store.id}
						store={store}
						submitText="Save changes"
						submittingText="Saving..."
						submitting={updateStore.isPending}
						errors={errors}
						onSubmit={onSubmit}
					/>
				)}
			</CardContent>
		</Card>
	)
}

StoresEditPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Stores", href: "/admin/stores" },
		{ title: "Edit Store", href: "" },
	],
}
