import { useEffect, useState } from "react"
import {
	ArrowRight,
	BellRing,
	ClipboardList,
	Link2,
	Smartphone,
	Store,
	UtensilsCrossed,
} from "lucide-react"
import type { LucideIcon } from "lucide-react"
import AppLogoMark from "@/components/app-logo-mark"
import LegalLinks from "@/components/legal/legal-links"
import { Card, CardContent } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { useApp } from "@/contexts/AppContext"
import { Head } from "@/lib/spa"

type Feature = { icon: LucideIcon; title: string; body: string }

const STEPS: Feature[] = [
	{
		icon: UtensilsCrossed,
		title: "Put up your menu",
		body: "Add what you sell and what it costs. Mark things sold out with one tap.",
	},
	{
		icon: Link2,
		title: "Share your storefront",
		body: "Put your link on your socials, your status or a poster at the counter. Customers order from their phones, no app or account needed.",
	},
	{
		icon: ClipboardList,
		title: "Serve and get paid",
		body: "Orders land on your screen with the customer's phone number. Move them along as you go and take M-Pesa or cash.",
	},
]

const FEATURES: Feature[] = [
	{
		icon: BellRing,
		title: "Never miss an order",
		body: "A chime and a phone notification for every new order, even when the app is closed.",
	},
	{
		icon: Smartphone,
		title: "Customers follow along",
		body: "Each customer gets a link showing whether their order is being prepared or ready.",
	},
	{
		icon: Store,
		title: "Grow to more than one kiosk",
		body: "Add staff, run several kiosks and see each day's orders and sales at a glance.",
	},
]

function FeatureCard({ feature }: { feature: Feature }) {
	return (
		<Card className="h-full bg-background/70 backdrop-blur-sm">
			<CardContent className="space-y-3">
				<div className="w-fit rounded-lg bg-primary/10 p-2 text-primary">
					<feature.icon className="size-5" />
				</div>
				<p className="font-semibold">{feature.title}</p>
				<p className="text-sm leading-6 text-muted-foreground">
					{feature.body}
				</p>
			</CardContent>
		</Card>
	)
}

function FoodPhoto({
	src,
	alt,
	className,
	eager = false,
}: {
	src: string
	alt: string
	className?: string
	eager?: boolean
}) {
	return (
		<img
			src={src}
			alt={alt}
			loading={eager ? "eager" : "lazy"}
			className={`size-full rounded-3xl object-cover shadow-xl ring-1 ring-black/5 ${className ?? ""}`}
		/>
	)
}

/** The landing page for kiosk owners. Customers arrive on a kiosk's menu link instead. */
export default function Welcome() {
	const { auth } = useApp()
	const [isCoarsePointer, setIsCoarsePointer] = useState(false)
	const [cursor, setCursor] = useState({
		x: 0,
		y: 0,
		visible: false,
	})

	useEffect(() => {
		const media = window.matchMedia("(pointer: coarse)")

		const updatePointerMode = () => {
			setIsCoarsePointer(media.matches)
		}

		updatePointerMode()
		media.addEventListener("change", updatePointerMode)

		return () => {
			media.removeEventListener("change", updatePointerMode)
		}
	}, [])

	useEffect(() => {
		if (isCoarsePointer) {
			return
		}

		const handleMouseMove = (event: MouseEvent) => {
			setCursor({
				x: event.clientX,
				y: event.clientY,
				visible: true,
			})
		}

		const handleMouseLeave = () => {
			setCursor((previous) => ({ ...previous, visible: false }))
		}

		window.addEventListener("mousemove", handleMouseMove)
		document.addEventListener("mouseleave", handleMouseLeave)

		return () => {
			window.removeEventListener("mousemove", handleMouseMove)
			document.removeEventListener("mouseleave", handleMouseLeave)
		}
	}, [isCoarsePointer])

	return (
		<div className="relative isolate min-h-svh overflow-hidden bg-background text-foreground">
			<Head title="Black Pepper" />

			{/* START: Cursor Magnifier */}
			{!isCoarsePointer && (
				<div
					aria-hidden="true"
					className="pointer-events-none fixed z-50 hidden md:block"
					style={{
						left: cursor.x,
						top: cursor.y,
						transform: "translate(-50%, -50%)",
						opacity: cursor.visible ? 0.8 : 0,
						transition:
							"left 420ms cubic-bezier(0.16,1,0.3,1), top 420ms cubic-bezier(0.16,1,0.3,1), opacity 320ms ease",
					}}>
					<div className="relative flex items-center justify-center">
						<div className="relative size-36 rounded-full border-2 border-white/70 bg-white/18 shadow-[0_30px_60px_-24px_rgba(15,23,42,0.75)] backdrop-blur-xl backdrop-saturate-150 dark:border-white/35 dark:bg-neutral-900/22">
							<div className="absolute -inset-3 rounded-full bg-white/22 blur-2xl dark:bg-white/12" />
							<div className="relative z-10 flex size-full items-center justify-center overflow-hidden rounded-full border border-white/70 bg-white/26 text-center backdrop-blur-xl backdrop-saturate-200 dark:border-white/30 dark:bg-neutral-900/20">
								<div className="absolute inset-0 bg-[radial-gradient(circle_at_32%_28%,rgba(255,255,255,0.78),transparent_42%),radial-gradient(circle_at_72%_72%,rgba(255,255,255,0.22),transparent_58%),linear-gradient(135deg,rgba(255,255,255,0.35),transparent_55%)] dark:bg-[radial-gradient(circle_at_32%_28%,rgba(255,255,255,0.34),transparent_42%),radial-gradient(circle_at_72%_72%,rgba(255,255,255,0.14),transparent_58%),linear-gradient(135deg,rgba(255,255,255,0.18),transparent_55%)]" />
							</div>
							<div className="absolute left-1/2 top-1/2 h-10 w-10 -translate-x-1/2 -translate-y-1/2 rounded-full border border-white/80 bg-white/24 backdrop-blur-sm dark:border-white/35 dark:bg-white/10" />
						</div>
					</div>
				</div>
			)}
			{/* END: Cursor Magnifier */}

			{/* START: Page Backdrop Elements */}
			<div
				aria-hidden="true"
				className="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
				<div className="absolute -left-40 -top-28 h-80 w-80 rounded-full bg-primary/36 blur-3xl dark:bg-primary/28" />
				<div className="absolute -right-24 top-36 h-96 w-96 rounded-full bg-secondary/80 blur-3xl dark:bg-primary/14" />
				<div className="absolute bottom-0 left-1/3 h-80 w-80 rounded-full bg-primary/18 blur-3xl dark:bg-primary/12" />
				<div className="bg-motion-drift bg-motion-delay-1 absolute left-[43%] top-[7%] h-44 w-44 -translate-x-1/2 rounded-[2.5rem] bg-secondary/70 dark:bg-primary/12" />
				<div className="bg-motion-rotate bg-motion-delay-2 absolute right-[3%] top-[55%] h-36 w-36 rotate-12 rounded-3xl bg-primary/24 dark:bg-primary/20" />
				<div className="bg-motion-float bg-motion-delay-3 absolute bottom-[38%] left-[6%] h-48 w-48 -rotate-12 rounded-full bg-primary/30 dark:bg-primary/24" />
				<div className="bg-motion-drift absolute bottom-[12%] right-[20%] h-56 w-56 rounded-[3rem] bg-secondary/80 dark:bg-primary/10" />
				<div className="absolute inset-0 bg-[radial-gradient(rgba(255,255,255,0.75)_1px,transparent_1px)] bg-size-[16px_16px] opacity-[0.12] dark:opacity-[0.05]" />
			</div>
			{/* END: Page Backdrop Elements */}

			{/* START: Header */}
			<header className="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
				<span className="flex items-center gap-2 text-lg font-semibold">
					<AppLogoMark className="size-7 text-primary" />
					Black Pepper
				</span>
				<nav className="flex items-center gap-2">
					{auth ? (
						<Link
							href="/admin/dashboard"
							variant="outline"
							size="sm"
							text="Dashboard"
						/>
					) : (
						<>
							<Link
								href="/login"
								variant="ghost"
								size="sm"
								text="Log in"
							/>
							<Link
								href="/register"
								variant="outline"
								size="sm"
								text="Get started"
							/>
						</>
					)}
				</nav>
			</header>
			{/* END: Header */}

			{/* START: Hero Section */}
			<section className="mx-auto grid max-w-6xl grid-cols-1 items-center gap-12 px-4 pt-12 pb-16 sm:px-6 lg:grid-cols-2 lg:pt-20">
				<div className="space-y-6">
					<p className="w-fit rounded-full border border-primary/20 bg-primary/8 px-4 py-1.5 text-sm text-primary backdrop-blur-sm">
						For kiosks, cafés and small food shops
					</p>
					<h1 className="text-4xl font-semibold tracking-tight text-balance sm:text-5xl lg:text-6xl">
						Your kiosk's storefront, run from one phone.
					</h1>
					<p className="text-lg leading-8 text-muted-foreground">
						Put your menu online, take orders and M-Pesa or cash payments, and
						keep track of every sale. Whether it's chai and mandazi or chips and
						nyama choma, you're selling in minutes.
					</p>
					<div className="flex flex-wrap gap-3">
						<Link
							href="/customer/dashboard"
							variant="outline"
							size="lg">
							View stores
							<ArrowRight className="size-4" />
						</Link>
						<Link
							href={auth ? "/admin/dashboard" : "/register"}
							variant="outline"
							size="lg">
							<Store className="size-4" />
							{auth ? "Go to your kiosk" : "Open your storefront"}
						</Link>
						<Link
							href="#how-it-works"
							variant="outline"
							size="lg"
							text="How it works"
						/>
					</div>
				</div>

				{/* START: Hero Photos */}
				<div className="relative">
					<div
						aria-hidden="true"
						className="pointer-events-none absolute -inset-x-8 -inset-y-10 -z-10 overflow-visible">
						<div className="bg-motion-float bg-motion-delay-1 absolute left-[2%] top-[8%] h-32 w-32 rounded-[1.6rem] bg-secondary dark:bg-primary/16" />
						<div className="bg-motion-rotate bg-motion-delay-2 absolute -right-[2%] top-[14%] h-28 w-28 rotate-12 rounded-2xl bg-primary/40 dark:bg-primary/32" />
						<div className="bg-motion-drift bg-motion-delay-3 absolute bottom-[14%] left-[14%] h-36 w-36 -rotate-12 rounded-full bg-primary/48 dark:bg-primary/36" />
						<div className="bg-motion-float absolute -bottom-[2%] right-[4%] h-40 w-40 rounded-[2.1rem] bg-secondary dark:bg-primary/16" />
					</div>

					<div className="grid h-96 grid-cols-2 grid-rows-2 gap-4 sm:h-[28rem]">
						<FoodPhoto
							src="/img/food/grill-skewers.webp"
							alt="Grilled meat skewers with dips"
							className="row-span-2"
							eager
						/>
						<FoodPhoto
							src="/img/food/burger-and-chips.webp"
							alt="A burger and a basket of chips"
							eager
						/>
						<FoodPhoto
							src="/img/food/pizza.webp"
							alt="A sliced pizza on a wooden board"
							eager
						/>
					</div>

					{/* START: Sample Order Card */}
					<div
						aria-hidden="true"
						className="bg-motion-drift absolute -bottom-6 -left-4 w-60 rounded-2xl border border-border/70 bg-background/85 p-4 shadow-xl backdrop-blur-md sm:-left-8">
						<div className="flex items-center gap-2 text-sm font-semibold">
							<span className="size-2 rounded-full bg-primary" />
							New order #1042
						</div>
						<p className="mt-1 text-sm text-muted-foreground">
							2× Chips masala, 1× Soda
						</p>
						<p className="mt-2 text-sm font-semibold text-primary">
							KSh 450 · M-Pesa
						</p>
					</div>
					{/* END: Sample Order Card */}

					{/* START: Sample Sales Card */}
					<div
						aria-hidden="true"
						className="bg-motion-float absolute -top-6 -right-2 rounded-2xl border border-border/70 bg-background/85 px-4 py-3 shadow-xl backdrop-blur-md sm:-right-6">
						<p className="text-xs text-muted-foreground">Today's sales</p>
						<p className="text-lg font-semibold">KSh 12,450</p>
					</div>
					{/* END: Sample Sales Card */}
				</div>
				{/* END: Hero Photos */}
			</section>
			{/* END: Hero Section */}

			{/* START: How It Works */}
			<section
				id="how-it-works"
				className="mx-auto max-w-6xl space-y-6 px-4 py-12 sm:px-6">
				<h2 className="text-2xl font-semibold">How it works</h2>
				<div className="grid gap-4 md:grid-cols-3">
					{STEPS.map((step) => (
						<FeatureCard
							key={step.title}
							feature={step}
						/>
					))}
				</div>
			</section>
			{/* END: How It Works */}

			{/* START: Food Band */}
			<section className="mx-auto max-w-6xl px-4 py-12 sm:px-6">
				<div className="relative overflow-hidden rounded-3xl">
					<div className="grid h-72 grid-cols-2 sm:h-80">
						<img
							src="/img/food/shared-plates.webp"
							alt="Plates of food on a table"
							loading="lazy"
							className="size-full object-cover"
						/>
						<img
							src="/img/food/breakfast-table.webp"
							alt="A breakfast table with waffles, eggs and juice"
							loading="lazy"
							className="size-full object-cover"
						/>
					</div>
					<div className="absolute inset-0 flex items-end bg-linear-to-t from-black/80 via-black/40 to-transparent p-6 sm:p-10">
						<div className="max-w-xl space-y-2 text-white">
							<h2 className="text-2xl font-semibold sm:text-3xl">
								Whatever you serve, sell more of it.
							</h2>
							<p className="text-white/85">
								Breakfast, lunch or late-night snacks: your customers see what's
								available right now and order before they reach the counter.
							</p>
						</div>
					</div>
				</div>
			</section>
			{/* END: Food Band */}

			{/* START: Features */}
			<section className="mx-auto max-w-6xl space-y-6 px-4 py-12 sm:px-6">
				<h2 className="text-2xl font-semibold">Made for a busy counter</h2>
				<div className="grid gap-4 md:grid-cols-3">
					{FEATURES.map((feature) => (
						<FeatureCard
							key={feature.title}
							feature={feature}
						/>
					))}
				</div>
			</section>
			{/* END: Features */}

			<footer className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-10 text-sm text-muted-foreground sm:px-6">
				<span>Black Pepper · part of Black</span>
				<LegalLinks />
			</footer>
		</div>
	)
}
