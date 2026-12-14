import { Bell, Download, Share, Smartphone, Zap } from "lucide-react"
import { Button } from "@/components/ui/button"
import { usePwaInstall } from "@/hooks/use-pwa-install"
import { Head } from "@/lib/spa"
import toast from "@/lib/toast"

const GET_APP_URL = "/get-app"

const BENEFITS = [
	{
		icon: Zap,
		title: "One tap away",
		description: "Open your order queue straight from your home screen.",
	},
	{
		icon: Bell,
		title: "Instant alerts",
		description: "Get push notifications for payments and reminders.",
	},
	{
		icon: Smartphone,
		title: "Feels native",
		description: "Runs full screen in a window of its own.",
	},
]

function isIos(): boolean {
	return /iphone|ipad|ipod/i.test(window.navigator.userAgent)
}

export default function GetApp() {
	const { canInstall, install, isInstalled } = usePwaInstall()

	async function handleInstall() {
		if (await install()) {
			toast.success("App installed", {
				description: "Black Pepper is now available from your home screen.",
			})
		}
	}

	return (
		<>
			<Head title="Get the app" />

			<div className="relative isolate flex min-h-[calc(100vh-10rem)] items-center justify-center overflow-hidden rounded-2xl border bg-secondary px-6 py-12 text-secondary-foreground shadow-sm sm:px-10">
				<div className="absolute inset-0 -z-10 bg-[linear-gradient(135deg,transparent_25%,currentColor_25%,currentColor_26%,transparent_26%,transparent_50%,currentColor_50%,currentColor_51%,transparent_51%)] bg-size-[2rem_2rem] opacity-10" />
				<div className="relative z-10 w-full max-w-xl text-center">
					<img
						src="/android-chrome-512x512.png"
						alt="Black Pepper"
						className="mx-auto mb-6 size-20 rounded-3xl shadow-lg shadow-black/20"
					/>
					<h1 className="text-3xl font-semibold tracking-tight sm:text-5xl">
						Get Black Pepper on your device
					</h1>
					<p className="mx-auto mt-4 max-w-lg text-base leading-7 text-secondary-foreground/75">
						Install the app to hear about new orders and run your kitchen,
						wherever you are.
					</p>

					{isInstalled ? (
						<div className="mt-8 rounded-xl border border-primary/30 bg-primary/10 p-4 text-sm text-primary">
							Black Pepper is already installed on this device.
						</div>
					) : canInstall ? (
						<Button
							size="lg"
							className="mt-8 gap-2"
							onClick={() => void handleInstall()}>
							<Download className="size-5" />
							Install Black Pepper
						</Button>
					) : (
						<div className="mt-8 rounded-xl border bg-background/60 p-4 text-left text-sm">
							{isIos() ? (
								<p>
									In Safari, tap{" "}
									<Share
										className="inline size-4 align-text-bottom"
										aria-label="Share"
									/>{" "}
									then <strong>Add to Home Screen</strong>.
								</p>
							) : (
								<p>
									Open your browser menu and choose <strong>Install app</strong>{" "}
									or <strong>Add to Home Screen</strong>.
								</p>
							)}
						</div>
					)}

					<ul className="mt-10 grid gap-4 text-left sm:grid-cols-3">
						{BENEFITS.map((benefit) => (
							<li
								key={benefit.title}
								className="flex gap-3 sm:flex-col sm:gap-2">
								<benefit.icon className="size-5 shrink-0 text-primary" />
								<div>
									<p className="text-sm font-medium">{benefit.title}</p>
									<p className="text-sm text-secondary-foreground/70">
										{benefit.description}
									</p>
								</div>
							</li>
						))}
					</ul>
				</div>
			</div>
		</>
	)
}

GetApp.layout = {
	breadcrumbs: [
		{
			title: "Get App",
			href: GET_APP_URL,
		},
	],
}
