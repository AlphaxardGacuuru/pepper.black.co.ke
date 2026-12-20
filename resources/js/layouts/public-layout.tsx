import type { ReactNode } from "react"
import AppLogoMark from "@/components/app-logo-mark"
import LegalLinks from "@/components/legal/legal-links"
import { Link } from "@/components/ui/link"

/** The customer pages (a kitchen's menu and an order's progress) and the legal pages. No sidebar, and no login needed to open them. */
export default function PublicLayout({ children }: { children: ReactNode }) {
	return (
		<div className="min-h-svh bg-background text-foreground">
			<header className="sticky top-0 z-20 border-b bg-background/90 backdrop-blur">
				<div className="mx-auto flex h-14 max-w-3xl items-center px-4">
					<Link
						href="/"
						variant="text"
						size="none"
						className="flex items-center gap-2 font-semibold normal-case text-foreground">
						<AppLogoMark className="size-6 fill-current text-primary" />
						Black Pepper
					</Link>
				</div>
			</header>
			<main className="mx-auto max-w-3xl px-4 py-6">{children}</main>
			<footer className="mx-auto max-w-3xl space-y-2 px-4 pb-8 text-center text-xs text-muted-foreground">
				<p>Ordering by Black Pepper</p>
				<LegalLinks />
			</footer>
		</div>
	)
}
