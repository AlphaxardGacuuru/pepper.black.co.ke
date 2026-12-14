import { useEffect, useState } from "react"
import type { FormEvent } from "react"
import { Button } from "@/components/ui/button"
import { Checkbox } from "@/components/ui/checkbox"
import { Input } from "@/components/ui/input"
import { Link } from "@/components/ui/link"
import { SelectField, SelectItem } from "@/components/ui/select"
import { Spinner } from "@/components/ui/spinner"
import Axios from "@/lib/axios"
import { useQuery } from "@tanstack/react-query"

export type StaffFormValues = {
	name: string
	email: string
	phone: string
	gender: string
	kitchenId: string
	userRoles: string[]
}

type Option = {
	id: string
	name: string
}

type OptionsResponse = {
	data: Option[]
}

type Props = {
	initialValues?: Partial<StaffFormValues> & { roleNames?: string[] }
	submitText: string
	submittingText: string
	submitting: boolean
	cancelHref: string
	onSubmit: (values: StaffFormValues) => void
}

export default function StaffForm({
	initialValues,
	submitText,
	submittingText,
	submitting,
	cancelHref,
	onSubmit,
}: Props) {
	const [name, setName] = useState(initialValues?.name ?? "")
	const [email, setEmail] = useState(initialValues?.email ?? "")
	const [phone, setPhone] = useState(initialValues?.phone ?? "")
	const [gender, setGender] = useState(initialValues?.gender ?? "")
	const [kitchenId, setKitchenId] = useState(initialValues?.kitchenId ?? "")
	const [userRoles, setUserRoles] = useState<string[]>(
		initialValues?.userRoles ?? []
	)

	const { data: kitchens } = useQuery({
		queryKey: ["staff-form", "kitchens"],
		queryFn: () =>
			Axios.get<OptionsResponse>("api/kitchens", {
				params: { idAndName: true },
			}).then((response) => response.data.data),
	})

	const { data: roles } = useQuery({
		queryKey: ["staff-form", "roles"],
		queryFn: () =>
			Axios.get<OptionsResponse>("api/roles", {
				params: { idAndName: true },
			}).then((response) => response.data.data),
	})

	useEffect(() => {
		if (!roles || !initialValues?.roleNames || initialValues.userRoles) {
			return
		}

		setUserRoles(
			roles
				.filter((role) => initialValues.roleNames?.includes(role.name))
				.map((role) => role.id)
		)
	}, [initialValues?.roleNames, initialValues?.userRoles, roles])

	const toggleRole = (roleId: string, checked: boolean) => {
		setUserRoles((current) =>
			checked
				? current.includes(roleId)
					? current
					: [...current, roleId]
				: current.filter((id) => id !== roleId)
		)
	}

	const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
		event.preventDefault()

		onSubmit({
			name,
			email,
			phone,
			gender,
			kitchenId,
			userRoles,
		})
	}

	return (
		<form
			className="space-y-6"
			onSubmit={handleSubmit}>
			<div className="grid gap-4 sm:grid-cols-2">
				<Input
					label="Name"
					value={name}
					onChange={(event) => setName(event.target.value)}
					required
				/>
				<Input
					label="Email"
					type="email"
					value={email}
					onChange={(event) => setEmail(event.target.value)}
					required
				/>
				<Input
					label="Phone"
					type="tel"
					value={phone}
					onChange={(event) => setPhone(event.target.value)}
					required
				/>
				<SelectField
					label="Gender"
					value={gender}
					onValueChange={setGender}
					placeholder="Select gender"
					required>
					<SelectItem value="male">Male</SelectItem>
					<SelectItem value="female">Female</SelectItem>
				</SelectField>
				<SelectField
					label="Kitchen"
					value={kitchenId}
					onValueChange={setKitchenId}
					placeholder="Select kitchen"
					required>
					{kitchens?.map((kitchen) => (
						<SelectItem
							key={kitchen.id}
							value={kitchen.id}>
							{kitchen.name}
						</SelectItem>
					))}
				</SelectField>
			</div>

			<div className="space-y-3">
				<div>
					<p className="text-sm font-medium">Roles</p>
					<p className="text-sm text-muted-foreground">
						Select the roles this staff member should have.
					</p>
				</div>
				<div className="grid gap-3 sm:grid-cols-2">
					{roles?.map((role) => (
						<label
							key={role.id}
							className="flex items-center gap-2 text-sm">
							<Checkbox
								checked={userRoles.includes(role.id)}
								onCheckedChange={(checked) =>
									toggleRole(role.id, checked === true)
								}
							/>
							{role.name}
						</label>
					))}
				</div>
			</div>

			<div className="flex flex-wrap justify-end gap-2">
				<Link
					href={cancelHref}
					variant="outline"
					size="sm"
					text="Cancel"
				/>
				<Button
					type="submit"
					disabled={submitting}>
					{submitting && <Spinner />}
					{submitting ? submittingText : submitText}
				</Button>
			</div>
		</form>
	)
}
