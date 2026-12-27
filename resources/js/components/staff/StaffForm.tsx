import { useEffect, useState } from "react"
import type { FormEvent } from "react"
import { Button } from "@/components/ui/button"
import { Checkbox } from "@/components/ui/checkbox"
import { Input } from "@/components/ui/input"
import { Link } from "@/components/ui/link"
import { SelectField, SelectItem } from "@/components/ui/select"
import { Spinner } from "@/components/ui/spinner"
import StaffUserSearch, {
	type FoundUser,
} from "@/components/staff/StaffUserSearch"
import Axios from "@/lib/axios"
import { useQuery } from "@tanstack/react-query"

export type StaffFormValues = {
	/** An existing user picked from the search; their details aren't sent. */
	userId?: string | null
	name: string
	email: string
	phone: string
	gender: string
	storeId: string
	userRoles: string[]
}

type Option = {
	id: string
	name: string
}

/** What each store role is for, shown under it in the picker. */
const ROLE_DESCRIPTIONS: Record<string, string> = {
	Admin: "Runs the store alongside the owner.",
	"Store Manager": "Looks after the store's details, opening hours and staff.",
	"Menu Manager": "Keeps the menu, prices and photos up to date.",
	"Orders Manager": "Watches the live orders and moves them along.",
	Cook: "Prepares the orders.",
	Delivery: "Takes orders out to customers.",
}

/** The platform owner's role, never a store's to give out. */
const SUPER_ADMIN_ROLE = "Super Admin"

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
	const [storeId, setStoreId] = useState(initialValues?.storeId ?? "")
	// Adding staff (not editing) can pick someone who already has an account.
	const isAdding = !initialValues
	const [pickedUser, setPickedUser] = useState<FoundUser | null>(null)
	const [userRoles, setUserRoles] = useState<string[]>(
		initialValues?.userRoles ?? []
	)

	const { data: stores } = useQuery({
		queryKey: ["staff-form", "stores"],
		queryFn: () =>
			Axios.get<OptionsResponse>("api/stores", {
				params: { idAndName: true },
			}).then((response) => response.data.data),
	})

	const { data: roles } = useQuery({
		queryKey: ["staff-form", "roles"],
		queryFn: () =>
			Axios.get<OptionsResponse>("api/roles", {
				params: { idAndName: true },
			}).then((response) =>
				response.data.data.filter((role) => role.name !== SUPER_ADMIN_ROLE)
			),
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
			userId: pickedUser?.id ?? null,
			name,
			email,
			phone,
			gender,
			storeId,
			userRoles,
		})
	}

	return (
		<form
			className="space-y-6"
			onSubmit={handleSubmit}>
			{isAdding &&
				(pickedUser ? (
					<div className="flex items-center justify-between gap-3 rounded-lg border p-3">
						<div className="min-w-0">
							<p className="truncate font-medium">{pickedUser.name}</p>
							<p className="truncate text-xs text-muted-foreground">
								{pickedUser.email} · already has an account
							</p>
						</div>
						<Button
							type="button"
							size="sm"
							onClick={() => setPickedUser(null)}>
							Change
						</Button>
					</div>
				) : (
					<StaffUserSearch onPick={setPickedUser} />
				))}

			<div className="grid gap-4 sm:grid-cols-2">
				{!pickedUser && (
					<>
						{/* Name Start */}
						<Input
							label="Name"
							value={name}
							onChange={(event) => setName(event.target.value)}
							required
						/>
						{/* Name End */}
						{/* Email Start */}
						<Input
							label="Email"
							type="email"
							value={email}
							onChange={(event) => setEmail(event.target.value)}
							required
						/>
						{/* Email End */}
					</>
				)}
				{/* A picked account is only asked for what it lacks. */}
				{!pickedUser?.hasPhone && (
					<>
						{/* Phone Start */}
						<Input
							label="Phone (e.g. 0712345678)"
							type="tel"
							value={phone}
							onChange={(event) => setPhone(event.target.value)}
							required
						/>
						{/* Phone End */}
					</>
				)}
				{!pickedUser?.hasGender && (
					<>
						{/* Gender Start */}
						<SelectField
							label="Gender"
							value={gender}
							onValueChange={setGender}
							required>
							<SelectItem value="male">Male</SelectItem>
							<SelectItem value="female">Female</SelectItem>
						</SelectField>
						{/* Gender End */}
					</>
				)}
				<SelectField
					label="Store"
					value={storeId}
					onValueChange={setStoreId}
					required>
					{stores?.map((store) => (
						<SelectItem
							key={store.id}
							value={store.id}>
							{store.name}
						</SelectItem>
					))}
				</SelectField>
			</div>

			<div className="space-y-3">
				<div>
					<p className="text-sm font-medium">Roles</p>
					<p className="text-sm text-muted-foreground">
						Select what this person does. For now roles are labels: everyone on
						the staff can manage the whole store.
					</p>
				</div>
				<div className="grid gap-3 sm:grid-cols-2">
					{roles?.map((role) => (
						<label
							key={role.id}
							className="flex items-start gap-2 text-sm">
							<Checkbox
								checked={userRoles.includes(role.id)}
								onCheckedChange={(checked) =>
									toggleRole(role.id, checked === true)
								}
								className="mt-0.5"
							/>
							<span className="space-y-0.5">
								<span className="block font-medium">{role.name}</span>
								{ROLE_DESCRIPTIONS[role.name] && (
									<span className="block text-xs text-muted-foreground">
										{ROLE_DESCRIPTIONS[role.name]}
									</span>
								)}
							</span>
						</label>
					))}
				</div>
			</div>

			{/* Cancel and save the same size, at either end. */}
			<div className="flex justify-between gap-2">
				<Link
					href={cancelHref}
					variant="outline"
					text="Cancel"
					className="w-36"
				/>
				<Button
					type="submit"
					className="w-36"
					disabled={submitting}>
					{submitting && <Spinner />}
					{submitting ? submittingText : submitText}
				</Button>
			</div>
		</form>
	)
}
