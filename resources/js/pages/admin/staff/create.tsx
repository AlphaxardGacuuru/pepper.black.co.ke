import { useNavigate } from "@tanstack/react-router"
import { useMutation } from "@tanstack/react-query"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import InviteStaffButton from "@/components/staff/InviteStaffButton"
import StaffForm, { type StaffFormValues } from "@/components/staff/StaffForm"
import Axios from "@/lib/axios"
import toast from "@/lib/toast"
import { errorMessage } from "@/queries/kitchens"

export default function StaffCreatePage() {
	const navigate = useNavigate()
	const createStaff = useMutation({
		mutationFn: (payload: StaffFormValues) =>
			Axios.post<{ message?: string }>("api/staff", payload),
		onSuccess: (response) => {
			toast.success(response.data.message ?? "Staff member created")
			navigate({ to: "/admin/staff" })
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
				<div className="flex flex-wrap items-center justify-between gap-3">
					<CardTitle>Add staff member</CardTitle>
					<InviteStaffButton />
				</div>
			</CardHeader>
			<CardContent>
				<StaffForm
					submitText="Create staff"
					submittingText="Creating..."
					submitting={createStaff.isPending}
					cancelHref="/admin/staff"
					onSubmit={(values) => createStaff.mutate(values)}
				/>
			</CardContent>
		</Card>
	)
}

StaffCreatePage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Staff", href: "/admin/staff" },
		{ title: "Add Staff", href: "" },
	],
}
