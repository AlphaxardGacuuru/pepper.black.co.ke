import { useState } from "react"
import { useQuery } from "@tanstack/react-query"
import { UserRound } from "lucide-react"
import { useDebouncedValue } from "@/components/super/use-debounced-value"
import { Input } from "@/components/ui/input"
import { Spinner } from "@/components/ui/spinner"
import Axios from "@/lib/axios"

/** Someone with an account, shown with only enough to recognise them. */
export type FoundUser = {
	id: string
	name: string
	/** Masked, e.g. "wa•••@gmail.com". */
	email: string
	avatar: string | null
	/** Whether their account has these yet, so the form asks for the rest. */
	hasPhone: boolean
	hasGender: boolean
}

/**
 * Finds people who already have an account by name, email or phone, so
 * they're added as staff without retyping their details.
 */
export default function StaffUserSearch({
	onPick,
}: {
	onPick: (user: FoundUser) => void
}) {
	const [searchQuery, setSearchQuery] = useState("")
	const search = useDebouncedValue(searchQuery).trim()

	const { data: users, isFetching } = useQuery({
		queryKey: ["staff", "users", search],
		queryFn: () =>
			Axios.get<{ data: FoundUser[] }>("api/staff/users", {
				params: { search },
			}).then((response) => response.data.data),
		enabled: search.length >= 3,
	})

	return (
		<div className="space-y-2">
			{/* User Search Start */}
			<Input
				type="search"
				label="Find an existing user (name, email or phone)"
				value={searchQuery}
				onChange={(event) => setSearchQuery(event.target.value)}
				helperText="Type at least 3 characters. Not on Black Pepper yet? Invite them, or fill in their details below."
			/>
			{/* User Search End */}
			{search.length >= 3 &&
				(isFetching && !users ? (
					<div className="flex justify-center py-3">
						<Spinner />
					</div>
				) : users?.length ? (
					<ul className="divide-y rounded-lg border">
						{users.map((user) => (
							<li key={user.id}>
								<button
									type="button"
									onClick={() => onPick(user)}
									className="flex w-full items-center gap-3 p-3 text-left hover:bg-accent">
									{user.avatar ? (
										<img
											src={user.avatar}
											alt=""
											className="size-9 rounded-full object-cover"
										/>
									) : (
										<span className="flex size-9 items-center justify-center rounded-full bg-secondary text-primary">
											<UserRound className="size-4" />
										</span>
									)}
									<span className="min-w-0">
										<span className="block truncate font-medium">
											{user.name}
										</span>
										<span className="block truncate text-xs text-muted-foreground">
											{user.email}
										</span>
									</span>
								</button>
							</li>
						))}
					</ul>
				) : (
					<p className="text-sm text-muted-foreground">
						Nobody matches "{search}". Invite them instead.
					</p>
				))}
		</div>
	)
}
