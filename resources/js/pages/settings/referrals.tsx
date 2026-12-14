import { useState } from "react"
import { Check, Copy, Share2 } from "lucide-react"
import Heading from "@/components/heading"
import InputError from "@/components/input-error"
import { Badge } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Skeleton } from "@/components/ui/skeleton"
import { Spinner } from "@/components/ui/spinner"
import { useClipboard } from "@/hooks/use-clipboard"
import { Head } from "@/lib/spa"
import toast from "@/lib/toast"
import { cn } from "@/lib/utils"
import { useMyReferrals, useSaveReferrer } from "@/queries/referrals"

const REFERRALS_URL = "/settings/referrals"

function formatDate(value: string | null): string {
	if (!value) {
		return ""
	}

	return new Date(value).toLocaleDateString("en-KE", {
		day: "numeric",
		month: "short",
		year: "numeric",
	})
}

function ReferralLink({ link }: { link: string }) {
	const [copiedText, copy] = useClipboard()
	const canShare = typeof navigator !== "undefined" && "share" in navigator

	async function handleCopy() {
		if (await copy(link)) {
			toast.success("Referral link copied")
		} else {
			toast.error("Couldn't copy the link")
		}
	}

	async function handleShare() {
		try {
			await navigator.share({
				title: "Black Pepper",
				text: "I take food orders for my kitchen on Black Pepper. Sign up with my link:",
				url: link,
			})
		} catch {
			// The user closed the share sheet; nothing to do.
		}
	}

	return (
		<div className="space-y-3">
			<Input
				readOnly
				value={link}
				aria-label="Your referral link"
				onFocus={(event) => event.target.select()}
			/>
			<div className="grid grid-cols-2 gap-2">
				<Button
					type="button"
					variant="outline"
					onClick={() => void handleCopy()}
					className={cn(!canShare && "col-span-2")}>
					{copiedText === link ? (
						<Check className="size-4" />
					) : (
						<Copy className="size-4" />
					)}
					{copiedText === link ? "Copied" : "Copy link"}
				</Button>
				{canShare && (
					<Button
						type="button"
						onClick={() => void handleShare()}>
						<Share2 className="size-4" />
						Share
					</Button>
				)}
			</div>
		</div>
	)
}

function WhoReferredYou() {
	const saveReferrer = useSaveReferrer()
	const [email, setEmail] = useState("")
	const [error, setError] = useState<string | undefined>()
	const [saved, setSaved] = useState(false)

	function handleSubmit(event: React.FormEvent<HTMLFormElement>) {
		event.preventDefault()
		setError(undefined)

		saveReferrer.mutate(email.trim(), {
			onSuccess: (data) => {
				setSaved(true)
				toast.success(data.message)
			},
			onError: (err: unknown) => {
				const e = err as {
					message?: string
					response?: { data?: { message?: string } }
				}
				const message =
					e.response?.data?.message ??
					e.message ??
					"Couldn't save your referrer"

				setError(message)
			},
		})
	}

	if (saved) {
		return (
			<p className="text-sm text-muted-foreground">
				Thanks! We have credited the person who referred you.
			</p>
		)
	}

	return (
		<form
			onSubmit={handleSubmit}
			className="space-y-3"
			aria-busy={saveReferrer.isPending}>
			<div className="grid gap-2">
				<Input
					id="referer"
					type="email"
					label="Their email address"
					name="referer"
					required
					autoComplete="off"
					value={email}
					onChange={(event) => setEmail(event.target.value)}
				/>
				<InputError message={error} />
			</div>
			<Button
				type="submit"
				disabled={saveReferrer.isPending || email.trim() === ""}>
				{saveReferrer.isPending && <Spinner />}
				Save referrer
			</Button>
		</form>
	)
}

export default function Referrals() {
	const { data, isLoading, isError, refetch } = useMyReferrals()

	return (
		<>
			<Head title="Referrals" />

			<h1 className="sr-only">Referrals</h1>

			<div className="space-y-6">
				<Heading
					variant="small"
					title="Invite other kitchens"
					description="Know someone who sells food from their kitchen or kiosk? Share your link so they can take orders on Black Pepper too."
				/>

				{isLoading && (
					<div className="space-y-3">
						<Skeleton className="h-9 w-full" />
						<Skeleton className="h-9 w-full" />
					</div>
				)}

				{isError && (
					<div className="space-y-3 rounded-lg border p-4 text-sm">
						<p>We couldn't load your referrals.</p>
						<Button
							type="button"
							variant="outline"
							size="sm"
							onClick={() => void refetch()}>
							Try again
						</Button>
					</div>
				)}

				{data && (
					<>
						<ReferralLink link={data.link} />

						<ul className="list-disc space-y-1 pl-5 text-sm text-muted-foreground">
							<li>
								Anyone who signs up through your link is linked to you for good.
							</li>
							<li>
								You can see below who joined and who has set up their kitchen.
							</li>
						</ul>
					</>
				)}
			</div>

			{data && (
				<div className="space-y-4">
					<Heading
						variant="small"
						title="Your referrals"
						description={
							data.referrals.length > 0
								? `${data.referrals.length} ${data.referrals.length === 1 ? "person has" : "people have"} joined with your link.`
								: undefined
						}
					/>
					{data.referrals.length === 0 ? (
						<p className="text-sm text-muted-foreground">
							No referrals yet. Share your link to get started.
						</p>
					) : (
						<ul className="divide-y rounded-xl border">
							{data.referrals.map((referral) => (
								<li
									key={referral.id}
									className="flex items-center justify-between gap-4 p-4">
									<div className="min-w-0">
										<p className="truncate text-sm font-medium">
											{referral.refereeName ?? "Deleted user"}
										</p>
										<p className="text-xs text-muted-foreground">
											Joined {formatDate(referral.createdAt)}
										</p>
									</div>
									<Badge variant={referral.hasKitchen ? "default" : "outline"}>
										{referral.hasKitchen ? "Kitchen set up" : "No kitchen yet"}
									</Badge>
								</li>
							))}
						</ul>
					)}
				</div>
			)}

			{data?.referredBy ? (
				<div className="space-y-4">
					<Heading
						variant="small"
						title="Who referred you?"
						description={`${data.referredBy.name} referred you to Black Pepper.`}
					/>
				</div>
			) : (
				<div className="space-y-4">
					<Heading
						variant="small"
						title="Who referred you?"
						description="If someone told you about Black Pepper and you didn't sign up with their link, enter their email so they get credit. You can only be referred once."
					/>
					<WhoReferredYou />
				</div>
			)}
		</>
	)
}

Referrals.layout = {
	breadcrumbs: [
		{
			title: "Referrals",
			href: REFERRALS_URL,
		},
	],
}
