import { useState } from "react"
import { useNavigate } from "@tanstack/react-router"
import { ArrowLeft } from "lucide-react"
import MenuItemForm from "@/components/menu/MenuItemForm"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { useApp } from "@/contexts/AppContext"
import toast from "@/lib/toast"
import {
	errorMessage,
	fieldErrors,
	kitchenFilter,
	useKitchenOptions,
	type FieldErrors,
} from "@/queries/kitchens"
import { useCreateMenuItem, type MenuItemPayload } from "@/queries/menu-items"

export default function MenuCreatePage() {
	const navigate = useNavigate()
	const { selectedKitchenId } = useApp()
	const { data: kitchens, isLoading } = useKitchenOptions()
	const createMenuItem = useCreateMenuItem()
	const [errors, setErrors] = useState<FieldErrors>({})
	// Remounts the form after each save, ready for the next item.
	const [formKey, setFormKey] = useState(0)

	const onSubmit = (payload: MenuItemPayload, addAnother: boolean) => {
		setErrors({})

		createMenuItem.mutate(payload, {
			onSuccess: (response) => {
				toast.success(response.message)

				if (addAnother) {
					setFormKey((key) => key + 1)

					return
				}

				navigate({ to: "/admin/menu" })
			},
			onError: (error) => {
				setErrors(fieldErrors(error))
				toast.error("Couldn't add the item", {
					description: errorMessage(error, "Please try again."),
				})
			},
		})
	}

	return (
		<Card className="overflow-hidden">
			<CardHeader className="pb-4">
				<div className="flex flex-wrap items-center justify-between gap-3">
					<CardTitle>Add to the menu</CardTitle>
					<Link
						href="/admin/menu"
						variant="outline"
						size="sm"
						icon={<ArrowLeft className="size-4" />}
						text="Back to menu"
					/>
				</div>
			</CardHeader>
			<CardContent>
				{isLoading ? (
					<Skeleton className="h-80 w-full" />
				) : kitchens?.length ? (
					<MenuItemForm
						key={formKey}
						kitchens={kitchens}
						defaultKitchenId={kitchenFilter(selectedKitchenId)}
						submitText="Save and add another"
						submittingText="Saving..."
						submitting={createMenuItem.isPending}
						errors={errors}
						onSubmit={(payload) => onSubmit(payload, true)}
					/>
				) : (
					<div className="space-y-4 py-6 text-center">
						<p className="text-muted-foreground">
							Add your kitchen first, then its menu.
						</p>
						<Link
							href="/admin/kitchens/create"
							variant="solid"
							size="sm"
							text="Add kitchen"
						/>
					</div>
				)}
			</CardContent>
		</Card>
	)
}

MenuCreatePage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Menu", href: "/admin/menu" },
		{ title: "Add item", href: "" },
	],
}
