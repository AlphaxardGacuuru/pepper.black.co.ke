import { useEffect, useState } from "react"
import GoogleIcon from "@/components/google-icon"
import LegalLinks from "@/components/legal/legal-links"
import { Button } from "@/components/ui/button"
import { Link } from "@/components/ui/link"
import { Spinner } from "@/components/ui/spinner"
import toast from "@/lib/toast"
import { withReferral } from "@/queries/referrals"

type Props = {
	googleLoginUrl?: string
	/** The sentence before the terms links, under the button. */
	notice: string
	/** The line under it pointing to the other page, e.g. "Already have an account?". */
	switchPrompt: string
	switchText: string
	switchHref: string
}

/**
 * Signing in and signing up are both just "Continue with Google": a new
 * Google account gets an account here, an existing one is signed in.
 */
export default function GoogleSignIn({
	googleLoginUrl = "/login/google/redirect",
	notice,
	switchPrompt,
	switchText,
	switchHref,
}: Props) {
	const [redirecting, setRedirecting] = useState(false)

	// A failed Google round trip comes back as /login?error=...
	const oauthError = new URLSearchParams(window.location.search).get("error")

	useEffect(() => {
		if (oauthError) {
			toast.error(oauthError)
		}
	}, [oauthError])

	return (
		<div className="flex flex-col gap-6">
			<Button
				type="button"
				variant="transparent"
				className="w-full"
				disabled={redirecting}
				asChild>
				<a
					href={withReferral(googleLoginUrl)}
					onClick={(event) => {
						if (redirecting) {
							event.preventDefault()

							return
						}

						setRedirecting(true)
					}}
					className={redirecting ? "pointer-events-none" : undefined}
					aria-disabled={redirecting}>
					{redirecting ? (
						<>
							<Spinner />
							Redirecting to Google...
						</>
					) : (
						<>
							<GoogleIcon />
							Continue with Google
						</>
					)}
				</a>
			</Button>

			<LegalLinks notice={notice} />

			<div className="text-center text-sm text-muted-foreground">
				{switchPrompt}{" "}
				<Link
					href={switchHref}
					variant="text"
					size="none">
					{switchText}
				</Link>
			</div>
		</div>
	)
}
