import { Head } from "@/lib/spa"
import { useState } from "react"
import { useQuery } from "@tanstack/react-query"
import ProfileController from "@/actions/App/Http/Controllers/Settings/ProfileController"
import DeleteUser from "@/components/delete-user"
import Heading from "@/components/heading"
import InputError from "@/components/input-error"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Skeleton } from "@/components/ui/skeleton"
import axios from "@/lib/axios"
import { AUTH_QUERY } from "@/middleware/auth"
import { edit } from "@/routes/profile"
import { send } from "@/routes/verification"

export default function Profile({
	mustVerifyEmail = false,
	status,
}: {
	mustVerifyEmail: boolean
	status?: string
}) {
	const {
		data: cachedAuth,
		isFetchedAfterMount,
		isError,
	} = useQuery(AUTH_QUERY)
	// The form copies its values once, so it waits for this visit's account
	// rather than starting from a copy saved before the last change.
	const auth = isFetchedAfterMount || isError ? cachedAuth : undefined
	const user = {
		name: auth?.name ?? "",
		email: auth?.email ?? "",
		phone: typeof auth?.phone === "string" ? auth.phone : "",
		houseNumber: typeof auth?.houseNumber === "string" ? auth.houseNumber : "",
		email_verified_at: auth?.email_verified_at ?? null,
	}
	const [processing, setProcessing] = useState(false)
	const [errors, setErrors] = useState<Record<string, string>>({})

	async function handleSubmit(event: React.FormEvent<HTMLFormElement>) {
		event.preventDefault()
		setProcessing(true)
		setErrors({})
		const fd = new FormData(event.currentTarget)
		try {
			const { action, method } = ProfileController.update.form()
			const response = await axios.request({
				url: action,
				method,
				data: Object.fromEntries(fd),
			})
			const finalUrl = (response.request as XMLHttpRequest | null)?.responseURL
			if (finalUrl) {
				// Load the saved details on reload, not the account cached from before.
				localStorage.removeItem("auth")
				window.location.assign(finalUrl)
			}
		} catch (err: unknown) {
			const e = err as {
				response?: {
					status?: number
					data?: { errors?: Record<string, string | string[]> }
				}
			}
			if (e.response?.status === 422) {
				const raw = e.response.data?.errors ?? {}
				setErrors(
					Object.fromEntries(
						Object.entries(raw).map(([k, v]) => [
							k,
							Array.isArray(v) ? String(v[0] ?? "") : String(v),
						])
					)
				)
			}
		} finally {
			setProcessing(false)
		}
	}

	return (
		<>
			<Head title="Profile settings" />

			<h1 className="sr-only">Profile settings</h1>

			<div className="space-y-6">
				<Heading
					variant="small"
					title="Profile information"
					description="Update your name, email address and delivery details"
				/>

				{!auth ? (
					<Skeleton className="h-96 w-full" />
				) : (
					<form
						key={auth.id}
						onSubmit={handleSubmit}
						className="space-y-6">
						{/* Name Start */}
						<div className="grid gap-2">
							<Input
								id="name"
								label="Full name"
								className="mt-1 block w-full"
								defaultValue={user.name}
								name="name"
								required
								autoComplete="name"
							/>

							<InputError
								className="mt-2"
								message={errors.name}
							/>
						</div>
						{/* Name End */}

						{/* Email Start */}
						<div className="grid gap-2">
							<Input
								id="email"
								label="Email address"
								type="email"
								className="mt-1 block w-full"
								defaultValue={user.email}
								name="email"
								required
								autoComplete="username"
							/>

							<InputError
								className="mt-2"
								message={errors.email}
							/>
						</div>
						{/* Email End */}

						{mustVerifyEmail && user.email_verified_at === null && (
							<div>
								<p className="-mt-4 text-sm text-muted-foreground">
									Your email address is unverified.{" "}
									<button
										type="button"
										onClick={() =>
											axios.request({ url: send().url, method: send().method })
										}
										className="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500">
										Click here to resend the verification email.
									</button>
								</p>

								{status === "verification-link-sent" && (
									<div className="mt-2 text-sm font-medium text-green-600">
										A new verification link has been sent to your email address.
									</div>
								)}
							</div>
						)}

						{/* Phone Start */}
						<div className="grid gap-2">
							<Input
								id="phone"
								label="Phone (e.g. 0712 345 678)"
								type="tel"
								inputMode="tel"
								className="mt-1 block w-full"
								defaultValue={user.phone}
								name="phone"
								autoComplete="tel"
								helperText="Filled in for you when you order from a store."
							/>

							<InputError
								className="mt-2"
								message={errors.phone}
							/>
						</div>
						{/* Phone End */}

						{/* House Number Start */}
						<div className="grid gap-2">
							<Input
								id="house_number"
								label="House number (e.g. C12)"
								className="mt-1 block w-full"
								defaultValue={user.houseNumber}
								name="house_number"
								helperText="Where stores deliver your orders."
							/>

							<InputError
								className="mt-2"
								message={errors.house_number}
							/>
						</div>
						{/* House Number End */}

						<div className="flex items-center gap-4">
							<Button
								disabled={processing}
								data-test="update-profile-button">
								Save
							</Button>
						</div>
					</form>
				)}
			</div>

			<DeleteUser />
		</>
	)
}

Profile.layout = {
	breadcrumbs: [
		{
			title: "Profile settings",
			href: edit(),
		},
	],
}
