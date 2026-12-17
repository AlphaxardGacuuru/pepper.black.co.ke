import { Share2 } from "lucide-react"
import { Button } from "@/components/ui/button"
import { useApp } from "@/contexts/AppContext"
import toast from "@/lib/toast"

/**
 * Shares a sign-up link for someone to join as staff, through the phone's
 * share sheet (WhatsApp, SMS...), or copies it where sharing isn't
 * supported. The link carries the owner's referral code; once the person
 * has signed up, the owner finds them with "Find an existing user".
 */
export default function InviteStaffButton() {
	const { auth } = useApp()

	const invite = async () => {
		const url = `${window.location.origin}/register?ref=${auth?.id ?? ""}`
		const text = `Hi! I'd like you to help run my kitchen on Black Pepper. Sign up here and send me the email you used, so I can add you as staff: ${url}`

		if (navigator.share) {
			try {
				await navigator.share({
					title: "Join my kitchen on Black Pepper",
					text,
				})
			} catch {
				// They closed the share sheet.
			}

			return
		}

		try {
			await navigator.clipboard.writeText(text)
			toast.success("Invite copied", {
				description: "Paste it into WhatsApp, SMS or an email.",
			})
		} catch {
			toast.error("Couldn't copy the invite", { description: url })
		}
	}

	return (
		<Button
			type="button"
			size="sm"
			onClick={invite}>
			<Share2 className="size-4" />
			Invite staff
		</Button>
	)
}
