import { useNavigate } from "@tanstack/react-router"
import { useMutation } from "@tanstack/react-query"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import StaffForm, { type StaffFormValues } from "@/components/staff/StaffForm"
import Axios from "@/lib/axios"
import toast from "@/lib/toast"
import { errorMessage } from "@/queries/kitchens"

export default function SuperStaffCreatePage() {
	const navigate = useNavigate()
	const createStaff = useMutation({
		mutationFn: (payload: StaffFormValues) =>
			Axios.post<{ message?: string }>("api/staff", payload),
		onSuccess: (response) => {
			toast.success(response.data.message ?? "Staff member created")
			navigate({ to: "/super/staff" })
		},
		onError: (error) =>
			toast.error("Couldn't create staff member", {
				description: errorMessage(
					error,
					"Please check the form and try again."
				),
			}),
	})

	return (
		<Card className="mx-auto max-w-3xl">
			<CardHeader>
				<CardTitle>Add staff member</CardTitle>
			</CardHeader>
			<CardContent>
				<StaffForm
					submitText="Create staff"
					submittingText="Creating..."
					submitting={createStaff.isPending}
					cancelHref="/super/staff"
					onSubmit={(values) => createStaff.mutate(values)}
				/>
			</CardContent>
		</Card>
	)
}

SuperStaffCreatePage.layout = {
	breadcrumbs: [
		{ title: "Super", href: "/super/dashboard" },
		{ title: "Staff", href: "/super/staff" },
		{ title: "Add Staff", href: "" },
	],
}
