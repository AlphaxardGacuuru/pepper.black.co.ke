import { Bell } from "lucide-react"
import { useEffect, useRef, useState } from "react"
import { useQueryClient } from "@tanstack/react-query"
import { Button } from "@/components/ui/button"
import {
	Dialog,
	DialogContent,
	DialogDescription,
	DialogFooter,
	DialogHeader,
	DialogTitle,
} from "@/components/ui/dialog"
import { Spinner } from "@/components/ui/spinner"
import { useApp } from "@/contexts/AppContext"
import {
	markPermissionsStepResolved,
	usePwaInstallStepResolved,
} from "@/hooks/use-onboarding-sequence"
import { useIsMobile } from "@/hooks/use-mobile"
import { usePwaInstall } from "@/hooks/use-pwa-install"
import { usePushNotifications } from "@/hooks/use-push-notifications"
import OnboardingController from "@/actions/App/Http/Controllers/OnboardingController"
import Axios from "@/lib/axios"
import toast from "@/lib/toast"

let hasPromptedForNotificationsThisVisit = false

export default function PermissionsOnboardingModal() {
	const { auth } = useApp()
	const queryClient = useQueryClient()
	const { isSupported, permission, subscribe } = usePushNotifications()
	const pwaInstallStepResolved = usePwaInstallStepResolved()
	const isMobile = useIsMobile()
	const { isInstalled } = usePwaInstall()

	const [open, setOpen] = useState(false)
	const [processing, setProcessing] = useState(false)
	const markedRef = useRef(false)

	const onboardedAt = auth?.settings?.permissionsOnboardedAt

	function markComplete() {
		if (markedRef.current) {
			return
		}
		markedRef.current = true

		Axios.post(OnboardingController.completePermissions.url()).then(() => {
			queryClient.invalidateQueries({ queryKey: ["auth"] })
		})
	}

	useEffect(() => {
		if (!auth || !pwaInstallStepResolved) {
			return
		}

		if (onboardedAt) {
			markPermissionsStepResolved()
			return
		}

		if (hasPromptedForNotificationsThisVisit) {
			return
		}

		// Desktop web and the installed app only. On a phone's browser it's
		// skipped without being marked done, so it still asks once they open
		// the installed app.
		if (isMobile && !isInstalled) {
			setOpen(false)
			markPermissionsStepResolved()
			return
		}

		if (!isSupported) {
			markComplete()
			setOpen(false)
			markPermissionsStepResolved()
			return
		}

		if (permission === "granted") {
			markComplete()
			setOpen(false)
			markPermissionsStepResolved()
			return
		}

		hasPromptedForNotificationsThisVisit = true
		setOpen(true)
	}, [
		auth,
		onboardedAt,
		isSupported,
		permission,
		pwaInstallStepResolved,
		isMobile,
		isInstalled,
	])

	async function handleEnable() {
		setProcessing(true)

		try {
			const enabled = await subscribe()

			if (enabled) {
				toast.success("Notifications enabled", {
					description: "You'll get a native alert for important updates.",
				})
				markComplete()
				setOpen(false)
				return
			}

			if (permission === "denied") {
				toast.error("Notifications blocked", {
					description:
						"Allow notifications for this site in your browser settings.",
				})
			}
		} finally {
			setProcessing(false)
			setOpen(false)
			markPermissionsStepResolved()
		}
	}

	function handleSkip() {
		setOpen(false)
		markPermissionsStepResolved()
	}

	return (
		<>
			<Dialog
				open={open}
				onOpenChange={(next) => {
					if (!next) {
						handleSkip()
					}
				}}>
				<DialogContent className="sm:max-w-sm">
					<div className="flex flex-col items-center gap-4 pt-2 text-center">
						<div className="flex size-16 items-center justify-center rounded-full bg-primary/10">
							<Bell className="size-8 text-primary" />
						</div>
						<DialogHeader className="items-center gap-2">
							<DialogTitle>Enable notifications</DialogTitle>
							<DialogDescription>
								Enable notifications so you hear about new orders, even
								when the app isn&apos;t open.
							</DialogDescription>
						</DialogHeader>
					</div>
					<DialogFooter className="sm:justify-center">
						<Button
							type="button"
							variant="outline"
							disabled={processing}
							onClick={handleSkip}>
							Not now
						</Button>
						<Button
							type="button"
							disabled={processing}
							onClick={() => void handleEnable()}>
							{processing && <Spinner className="size-4" />}
							Enable notifications
						</Button>
					</DialogFooter>
				</DialogContent>
			</Dialog>
		</>
	)
}
