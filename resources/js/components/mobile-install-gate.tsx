import { CheckCircle2, Download } from "lucide-react"
import { useMemo, useState, type ReactNode } from "react"
import { useLocation } from "@tanstack/react-router"
import AppLogo from "@/components/app-logo"
import LegalLinks from "@/components/legal/legal-links"
import ManualInstallSteps from "@/components/manual-install-steps"
import { Button } from "@/components/ui/button"
import { Spinner } from "@/components/ui/spinner"
import { useApp } from "@/contexts/AppContext"
import { usePwaInstall } from "@/hooks/use-pwa-install"
import { isCrawler, isMobileDevice, isStandalone } from "@/lib/device"
import { getManualInstallGuide } from "@/lib/manual-install"

// The only pages that stay in the browser: ones that can't work inside the
// installed app. The Google sign-in return and the links in emails (reset
// password, verify email) always open in the browser, and the install screen
// links to the legal pages.
const OPEN_IN_BROWSER = [
	/^\/socialite-callback/,
	/^\/reset-password\//,
	/^\/email\/verify/,
	/^\/terms$/,
	/^\/privacy$/,
]

// Back from Google sign-in to finish an order (?checkout=1): "Continue with
// Google" is the last step, so the page places the order it left and then
// shows it, before the install screen takes over on the next page.
const CHECKOUT_RETURN =
	/^\/customer\/stores\/[^/]+$/.test(window.location.pathname) &&
	new URLSearchParams(window.location.search).has("checkout")
		? window.location.pathname
		: null

function finishingCheckout(pathname: string): boolean {
	return (
		CHECKOUT_RETURN !== null &&
		(pathname === CHECKOUT_RETURN ||
			/^\/customer\/orders\/[^/]+$/.test(pathname))
	)
}

/**
 * On phones and tablets signed-in users only get the app installed: in a
 * browser tab every page in every portal, except OPEN_IN_BROWSER, is replaced
 * by the install screen, which can't be dismissed. Guests browse and sign in as usual, and desktop browsers are left
 * alone.
 */
export function MobileInstallGate({ children }: { children: ReactNode }) {
	const { pathname } = useLocation()
	const { auth } = useApp()

	// None of these can change during a visit (installing opens a new
	// window rather than turning this tab into the app).
	const mustInstall = useMemo(
		() => isMobileDevice() && !isStandalone() && !isCrawler(),
		[]
	)

	if (
		!mustInstall ||
		!auth ||
		OPEN_IN_BROWSER.some((path) => path.test(pathname)) ||
		finishingCheckout(pathname)
	) {
		return children
	}

	return <InstallScreen />
}

function InstallScreen() {
	const { canInstall, install, isInstalled } = usePwaInstall()
	const [processing, setProcessing] = useState(false)
	const manualGuide = useMemo(
		() => getManualInstallGuide({ includeBrowserMenu: true }),
		[]
	)

	async function handleInstall() {
		setProcessing(true)

		try {
			await install()
		} finally {
			setProcessing(false)
		}
	}

	return (
		<div className="flex min-h-svh flex-col items-center justify-between gap-8 bg-background px-4 py-10 text-foreground">
			<AppLogo
				variant="full"
				className="h-14 w-auto text-foreground"
			/>

			<div className="flex w-full max-w-sm flex-col items-center gap-6 text-center">
				<div className="flex size-16 items-center justify-center rounded-full bg-primary/10">
					{isInstalled ? (
						<CheckCircle2 className="size-8 text-primary" />
					) : (
						<Download className="size-8 text-primary" />
					)}
				</div>

				{isInstalled ? (
					<div className="space-y-2">
						<h1 className="text-2xl font-bold tracking-tight">
							Black Pepper is installed
						</h1>
						<p className="text-sm text-muted-foreground">
							Open it from your home screen to carry on.
						</p>
					</div>
				) : (
					<>
						<div className="space-y-2">
							<h1 className="text-2xl font-bold tracking-tight">
								Install Black Pepper to continue
							</h1>
							<p className="text-sm text-muted-foreground">
								On phones and tablets, Black Pepper runs as an app from your
								home screen. It takes a few seconds and gets you notified about
								new orders and order updates.
							</p>
						</div>

						{canInstall ? (
							<Button
								type="button"
								size="lg"
								className="w-full"
								disabled={processing}
								onClick={() => void handleInstall()}>
								{processing && <Spinner className="size-4" />}
								Install app
							</Button>
						) : (
							manualGuide && (
								<ManualInstallSteps
									guide={manualGuide}
									className="w-full rounded-xl border bg-card p-4"
								/>
							)
						)}
					</>
				)}
			</div>

			<LegalLinks />
		</div>
	)
}
