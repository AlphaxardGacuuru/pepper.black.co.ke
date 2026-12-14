import { useState } from "react"
import { useNavigate } from "@tanstack/react-router"
import { ArrowLeft } from "lucide-react"
import MenuItemForm from "@/components/menu/MenuItemForm"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import toast from "@/lib/toast"
import {
	errorMessage,
	fieldErrors,
	useKitchenOptions,
	type FieldErrors,
} from "@/queries/kitchens"
import {
	useMenuItem,
	useUpdateMenuItem,
	type MenuItemPayload,
} from "@/queries/menu-items"

export default function MenuEditPage({ id }: { id: string }) {
	const navigate = useNavigate()
	const { data: menuItem, isLoading, isError } = useMenuItem(id)
	const { data: kitchens = [] } = useKitchenOptions()
	const updateMenuItem = useUpdateMenuItem()
	const [errors, setErrors] = useState<FieldErrors>({})

	// The server keeps the item on its kitchen; kitchenId is ignored here.
	const onSubmit = (payload: MenuItemPayload) => {
		setErrors({})

		updateMenuItem.mutate(
			{ id, ...payload },
			{
				onSuccess: (response) => {
					toast.success(response.message)
					navigate({ to: "/admin/menu" })
				},
				onError: (error) => {
					setErrors(fieldErrors(error))
					toast.error("Couldn't save the item", {
						description: errorMessage(error, "Please try again."),
					})
				},
			}
		)
	}

	if (isError) {
		return (
			<Card>
				<CardContent className="py-10 text-center text-muted-foreground">
					This item couldn't be loaded. It may have been removed.
				</CardContent>
			</Card>
		)
	}

	return (
		<Card className="overflow-hidden">
			<CardHeader className="pb-4">
				<div className="flex flex-wrap items-center justify-between gap-3">
					<CardTitle>Edit {menuItem?.name ?? "item"}</CardTitle>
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
				{isLoading || !menuItem ? (
					<Skeleton className="h-80 w-full" />
				) : (
					<MenuItemForm
						menuItem={menuItem}
						kitchens={kitchens}
						submitText="Save changes"
						submittingText="Saving..."
						submitting={updateMenuItem.isPending}
						errors={errors}
						onSubmit={onSubmit}
					/>
				)}
			</CardContent>
		</Card>
	)
}

MenuEditPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Menu", href: "/admin/menu" },
		{ title: "Edit item", href: "" },
	],
}
