import { CircleHelp } from "lucide-react"
import { Link } from "@/components/ui/link"
import { useApp } from "@/contexts/AppContext"
import { useCurrentUrl } from "@/hooks/use-current-url"
import { detectPortal } from "@/lib/portal-context"

const SUPPORT_URL = "/customer/support"

/**
 * Help & support in the customer portal: a round button in the bottom
 * right corner, above the bottom nav on phones, and above a storefront's
 * totals bar while it shows (the page sets data-cart-bar on <body>).
 * Support needs an account, so guests don't get it.
 */
export function SupportButton() {
	const { auth } = useApp()
	const { currentUrl } = useCurrentUrl()

	if (!auth || detectPortal(currentUrl) !== "customer" || currentUrl === SUPPORT_URL) {
		return null
	}

	return (
		<Link
			href={SUPPORT_URL}
			variant="outline"
			size="icon"
			aria-label="Help & support"
			title="Help & support"
			className="fixed right-4 bottom-28 z-40 size-12 rounded-full bg-background shadow-lg transition-[bottom] md:right-6 md:bottom-6 in-data-cart-bar:bottom-42 md:in-data-cart-bar:bottom-20">
			<CircleHelp className="size-6" />
		</Link>
	)
}
