import { useNavigate } from "@tanstack/react-router"
import { useMutation, useQuery } from "@tanstack/react-query"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import StaffForm, { type StaffFormValues } from "@/components/staff/StaffForm"
import { Skeleton } from "@/components/ui/skeleton"
import Axios from "@/lib/axios"
import toast from "@/lib/toast"
import { errorMessage } from "@/queries/kitchens"

type StaffDetails = StaffFormValues & {
	id: string
	roleNames: string[]
}

type StaffResponse = {
	data: StaffDetails
}

export default function SuperStaffEditPage({ id }: { id: string }) {
	const navigate = useNavigate()
	const {
		data: staff,
		isLoading,
		isError,
	} = useQuery({
		queryKey: ["staff", "details", id],
		queryFn: () =>
			Axios.get<StaffResponse>(`api/staff/${id}`).then(
				(response) => response.data.data
			),
	})
	const updateStaff = useMutation({
		mutationFn: (payload: StaffFormValues) =>
			Axios.put<{ message?: string }>(`api/staff/${id}`, payload),
		onSuccess: (response) => {
			toast.success(response.data.message ?? "Staff member updated")
			navigate({ to: "/super/staff" })
		},
		onError: (error) =>
			toast.error("Couldn't update staff member", {
				description: errorMessage(
					error,
					"Please check the form and try again."
				),
			}),
	})

	return (
		<Card className="mx-auto max-w-3xl">
			<CardHeader>
				<CardTitle>Edit staff member</CardTitle>
			</CardHeader>
			<CardContent>
				{isLoading && (
					<div className="grid gap-4 sm:grid-cols-2">
						{Array.from({ length: 5 }).map((_, index) => (
							<Skeleton
								key={index}
								className="h-10"
							/>
						))}
					</div>
				)}
				{isError && (
					<p className="py-8 text-center text-sm text-muted-foreground">
						This staff member couldn't be loaded.
					</p>
				)}
				{staff && (
					<StaffForm
						key={staff.id}
						initialValues={staff}
						submitText="Update staff"
						submittingText="Updating..."
						submitting={updateStaff.isPending}
						cancelHref="/super/staff"
						onSubmit={(values) => updateStaff.mutate(values)}
					/>
				)}
			</CardContent>
		</Card>
	)
}

SuperStaffEditPage.layout = {
	breadcrumbs: [
		{ title: "Super", href: "/super/dashboard" },
		{ title: "Staff", href: "/super/staff" },
		{ title: "Edit Staff", href: "" },
	],
}
