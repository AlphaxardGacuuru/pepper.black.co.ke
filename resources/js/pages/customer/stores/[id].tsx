import {
	Fragment,
	useEffect,
	useEffectEvent,
	useMemo,
	useState,
	type FormEvent,
} from "react"
import { useQueryClient } from "@tanstack/react-query"
import { useNavigate, useSearch } from "@tanstack/react-router"
import {
	ArrowLeft,
	ArrowRight,
	Bike,
	Clock,
	MapPin,
	Minus,
	Phone,
	Plus,
	ShoppingBag,
	Store,
	UtensilsCrossed,
} from "lucide-react"
import GoogleIcon from "@/components/google-icon"
import { kes } from "@/components/stores/amounts"
import LegalLinks from "@/components/legal/legal-links"
import TermsConsent from "@/components/legal/terms-consent"
import { Button } from "@/components/ui/button"
import { Card, CardContent } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { Spinner } from "@/components/ui/spinner"
import { Textarea } from "@/components/ui/textarea"
import { ToggleGroup, ToggleGroupItem } from "@/components/ui/toggle-group"
import { useApp } from "@/contexts/AppContext"
import { useGoogleOneTap } from "@/hooks/use-google-one-tap"
import { cn } from "@/lib/utils"
import {
	DAY_NAMES,
	DAYS,
	hoursText,
	opensAtText,
	type OpeningHours,
} from "@/lib/opening-hours"
import { Head } from "@/lib/spa"
import toast from "@/lib/toast"
import { useLastOrder } from "@/queries/customer"
import { errorMessage, fieldErrors, type FieldErrors } from "@/queries/stores"
import {
	CUSTOMER_STORAGE_KEY,
	serviceFeeFor,
	usePlaceOrder,
	usePublicStore,
	type Fulfilment,
	type PublicMenuItem,
} from "@/queries/public"
import { withReferral } from "@/queries/referrals"

/** What the order form asks for; the name and email come from their Google account. */
type Customer = {
	customerPhone: string
	houseNumber: string
}

const EMPTY_CUSTOMER: Customer = {
	customerPhone: "",
	houseNumber: "",
}

/** The order's steps, in order; each has its own URL (?step=details) so back works. */
const STEPS = [
	{ key: "menu", title: "Pick your food" },
	{ key: "details", title: "Your details" },
	{ key: "confirm", title: "Confirm" },
] as const

type Step = (typeof STEPS)[number]["key"]

/** Fields the server can reject on the details step. */
const DETAIL_FIELDS = [
	"fulfilment",
	"customerPhone",
	"houseNumber",
	"notes",
	"paymentMethod",
]

/** The chosen option of a toggle (delivery or pickup, M-Pesa or cash) takes the primary colour. */
const CHOSEN_TOGGLE =
	"flex-1 data-[state=on]:bg-primary data-[state=on]:text-primary-foreground data-[state=on]:hover:bg-primary/90 data-[state=on]:hover:text-primary-foreground"

/** Today's hours in Nairobi, where the stores are. */
function todaysHours(openingHours: OpeningHours) {
	const weekday = new Date()
		.toLocaleDateString("en-US", {
			weekday: "short",
			timeZone: "Africa/Nairobi",
		})
		.toLowerCase() as keyof OpeningHours

	return openingHours[weekday]
}

/** The details from this browser's last order, so regulars don't retype them. */
function storedCustomer(): Customer {
	try {
		const raw = window.localStorage.getItem(CUSTOMER_STORAGE_KEY)

		const stored = raw ? (JSON.parse(raw) as Partial<Customer>) : {}

		// Only what the form still asks for; older visits saved a name and email too.
		return {
			customerPhone: stored.customerPhone ?? "",
			houseNumber: stored.houseNumber ?? "",
		}
	} catch {
		return EMPTY_CUSTOMER
	}
}

function storeCustomer(customer: Customer): void {
	try {
		window.localStorage.setItem(CUSTOMER_STORAGE_KEY, JSON.stringify(customer))
	} catch {
		// Storage unavailable: they'll type their details next time.
	}
}

/** An order waiting while its customer signs in with Google. */
type Draft = {
	cart: Record<string, number>
	customer: Customer
	notes: string
	fulfilment?: Fulfilment
	paymentMethod: string
	termsAccepted: boolean
}

const draftKey = (storeId: string) => `checkout:${storeId}`

/** The order this tab left for Google sign-in, when Google sent it back here. */
function resumedDraft(storeId: string): Draft | null {
	try {
		const raw = new URLSearchParams(window.location.search).has("checkout")
			? window.sessionStorage.getItem(draftKey(storeId))
			: null

		return raw ? (JSON.parse(raw) as Draft) : null
	} catch {
		return null
	}
}

function storeDraft(storeId: string, draft: Draft): void {
	try {
		window.sessionStorage.setItem(draftKey(storeId), JSON.stringify(draft))
	} catch {
		// Storage unavailable: they'll pick their dishes again after signing in.
	}
}

function clearDraft(storeId: string): void {
	try {
		window.sessionStorage.removeItem(draftKey(storeId))
	} catch {
		// Nothing was stored.
	}
}

function QuantityStepper({
	item,
	quantity,
	disabled,
	onChange,
}: {
	item: PublicMenuItem
	quantity: number
	disabled: boolean
	onChange: (quantity: number) => void
}) {
	if (quantity === 0) {
		return (
			<Button
				type="button"
				size="sm"
				disabled={disabled}
				aria-label={`Add ${item.name}`}
				onClick={() => onChange(1)}>
				<Plus className="size-4" />
				Add
			</Button>
		)
	}

	return (
		<div className="flex items-center gap-1">
			<Button
				type="button"
				size="icon"
				className="size-8"
				aria-label={`One less ${item.name}`}
				onClick={() => onChange(quantity - 1)}>
				<Minus className="size-4" />
			</Button>
			<span
				className="w-6 text-center font-semibold tabular-nums"
				aria-live="polite">
				{quantity}
			</span>
			<Button
				type="button"
				size="icon"
				className="size-8"
				disabled={disabled || quantity >= 50}
				aria-label={`One more ${item.name}`}
				onClick={() => onChange(quantity + 1)}>
				<Plus className="size-4" />
			</Button>
		</div>
	)
}

/** Where the customer is in the order: "Step 2 of 3 · Your details" over a bar per step. */
function StepProgress({ step }: { step: Step }) {
	const index = STEPS.findIndex((each) => each.key === step)

	return (
		<div className="space-y-2">
			<p className="text-sm text-muted-foreground">
				Step {index + 1} of {STEPS.length} ·{" "}
				<span className="font-medium text-foreground">
					{STEPS[index].title}
				</span>
			</p>
			<div className="grid grid-cols-3 gap-1.5">
				{STEPS.map((each, eachIndex) => (
					<span
						key={each.key}
						className={cn(
							"h-1.5 rounded-full",
							eachIndex <= index ? "bg-primary" : "bg-muted"
						)}
					/>
				))}
			</div>
		</div>
	)
}

/** A line of the order summary on the confirm step. */
function SummaryRow({ label, value }: { label: string; value: string }) {
	return (
		<div className="flex justify-between gap-4">
			<dt className="text-muted-foreground">{label}</dt>
			<dd className="text-right">{value}</dd>
		</div>
	)
}

/**
 * A store's menu, one step at a time: pick dishes, then how and where, then
 * confirm. Placing the order needs an account: Google's One Tap offers one
 * along the way, and otherwise the confirm button signs them in with Google
 * and brings them back to place it.
 */
export default function StoreMenuPage({ id }: { id: string }) {
	const navigate = useNavigate()
	const queryClient = useQueryClient()
	const { auth } = useApp()
	const { step: requestedStep } = useSearch({ strict: false }) as {
		step?: string
	}
	const { data: store, isLoading, isError } = usePublicStore(id)
	const placeOrder = usePlaceOrder(id)
	const { data: lastOrder } = useLastOrder(Boolean(auth))

	const [resumed] = useState(() => resumedDraft(id))
	// Back from Google: the confirm step until the order they left is sent.
	const [resuming, setResuming] = useState(Boolean(resumed))
	const [cart, setCart] = useState<Record<string, number>>(
		() => resumed?.cart ?? {}
	)
	const [customer, setCustomer] = useState<Customer>(
		() => resumed?.customer ?? storedCustomer()
	)
	const [notes, setNotes] = useState(resumed?.notes ?? "")
	const [fulfilmentChoice, setFulfilmentChoice] = useState<Fulfilment | null>(
		resumed?.fulfilment ?? null
	)
	const [paymentMethod, setPaymentMethod] = useState(
		resumed?.paymentMethod ?? "mpesa"
	)
	const [errors, setErrors] = useState<FieldErrors>({})
	const [termsAccepted, setTermsAccepted] = useState(
		resumed?.termsAccepted ?? false
	)
	const [redirecting, setRedirecting] = useState(false)

	// The server sends the menu in the owner's order; a Map keeps it.
	const categories = useMemo(
		() => [
			...(store?.menuItems ?? [])
				.reduce(
					(groups, item) =>
						groups.set(item.category ?? "Menu", [
							...(groups.get(item.category ?? "Menu") ?? []),
							item,
						]),
					new Map<string, PublicMenuItem[]>()
				)
				.entries(),
		],
		[store]
	)

	const lines = (store?.menuItems ?? [])
		.filter((item) => (cart[item.id] ?? 0) > 0)
		.map((item) => ({ item, quantity: cart[item.id] }))

	const itemCount = lines.reduce((total, line) => total + line.quantity, 0)
	const subtotal = lines.reduce(
		(total, line) => total + line.item.price * line.quantity,
		0
	)
	// Their choice when the store offers it, else what the store does.
	const fulfilments: Fulfilment[] = [
		...(store?.offersDelivery ? (["delivery"] as const) : []),
		...(store?.offersPickup ? (["pickup"] as const) : []),
	]
	const fulfilment: Fulfilment =
		fulfilmentChoice && fulfilments.includes(fulfilmentChoice)
			? fulfilmentChoice
			: (fulfilments[0] ?? "delivery")
	const deliveryFee = fulfilment === "delivery" ? (store?.deliveryFee ?? 0) : 0
	const serviceFee = serviceFeeFor(store?.serviceFee, subtotal)
	const total = subtotal + deliveryFee + serviceFee

	const setQuantity = (id: string, quantity: number) =>
		setCart((current) => ({ ...current, [id]: Math.max(0, quantity) }))

	const setField = (field: keyof Customer, value: string) =>
		setCustomer((current) => ({ ...current, [field]: value }))

	// Tells SupportButton the totals bar is showing, so it moves up out of the way.
	const showsTotalsBar = itemCount > 0

	useEffect(() => {
		if (!showsTotalsBar) {
			return
		}

		document.body.dataset.cartBar = ""

		return () => {
			delete document.body.dataset.cartBar
		}
	}, [showsTotalsBar])

	// Offer One Tap once there's something to order, until they're signed in.
	useGoogleOneTap(
		!auth &&
			!localStorage.getItem("sanctumToken") &&
			itemCount > 0 &&
			Boolean(store?.isOpen)
	)

	// The phone is asked for only until their profile has one (the order saves it there).
	const profilePhone = typeof auth?.phone === "string" ? auth.phone : ""
	const asksForPhone = !auth || !profilePhone

	// Terms are agreed once, on sign up (guests agree by continuing with
	// Google). Only an account made for them by a store is asked here.
	const asksForTerms = Boolean(auth) && !auth?.termsAcceptedAt

	const detailsDone =
		(!asksForPhone || customer.customerPhone.trim() !== "") &&
		(fulfilment !== "delivery" || customer.houseNumber.trim() !== "")

	// A step shows only once the ones before it are done; a refresh or an old
	// link lands on the furthest step they can be on.
	const reachable: Step[] = [
		"menu",
		...(itemCount > 0 ? (["details"] as const) : []),
		...(itemCount > 0 && detailsDone ? (["confirm"] as const) : []),
	]
	const wanted: Step = resuming
		? "confirm"
		: (STEPS.find((each) => each.key === requestedStep)?.key ?? "menu")
	const step: Step = reachable.includes(wanted)
		? wanted
		: reachable[reachable.length - 1]
	const previousStep = STEPS[STEPS.findIndex((each) => each.key === step) - 1]

	const stepHref = (to: Step) =>
		to === "menu"
			? `/customer/stores/${id}`
			: `/customer/stores/${id}?step=${to}`

	const goTo = (to: Step) => {
		navigate({ href: stepHref(to) })
		window.scrollTo({ top: 0 })
	}

	// Signed in: fill in whatever's blank from their profile, then their last order.
	useEffect(() => {
		if (!auth) {
			return
		}

		const profileHouseNumber =
			typeof auth.houseNumber === "string" ? auth.houseNumber : ""

		setCustomer((current) => ({
			customerPhone:
				current.customerPhone || profilePhone || lastOrder?.customerPhone || "",
			houseNumber:
				current.houseNumber ||
				profileHouseNumber ||
				lastOrder?.houseNumber ||
				"",
		}))
	}, [auth, lastOrder, profilePhone])

	const signInToOrder = () => {
		storeDraft(id, {
			cart,
			customer,
			notes,
			fulfilment,
			paymentMethod,
			// Continuing with Google is agreeing to the terms under the button.
			termsAccepted: true,
		})
		setRedirecting(true)

		const returnTo = `/customer/stores/${id}?checkout=1`

		window.location.assign(
			withReferral(
				`/login/google/redirect?redirect=${encodeURIComponent(returnTo)}`
			)
		)
	}

	const submit = () => {
		setErrors({})

		placeOrder.mutate(
			{
				...customer,
				fulfilment,
				notes,
				paymentMethod,
				items: lines.map((line) => ({
					menuItemId: line.item.id,
					quantity: line.quantity,
				})),
				terms: termsAccepted,
			},
			{
				onSuccess: (response) => {
					storeCustomer(customer)
					// A phone asked for here is now on their profile.
					queryClient.invalidateQueries({ queryKey: ["auth"] })
					navigate({ href: `/customer/orders/${response.data.id}` })
				},
				onError: (error) => {
					const errors = fieldErrors(error)

					setErrors(errors)

					if (DETAIL_FIELDS.some((field) => errors[field])) {
						goTo("details")
					}

					toast.error("Couldn't place your order", {
						description: errorMessage(error, "Please check your details."),
					})
				},
			}
		)
	}

	const onSubmit = (event: FormEvent) => {
		event.preventDefault()

		if (step === "menu") {
			goTo("details")

			return
		}

		if (step === "details") {
			if (!detailsDone) {
				setErrors({
					...(asksForPhone && !customer.customerPhone.trim()
						? { customerPhone: "Enter your phone number." }
						: {}),
					...(fulfilment === "delivery" && !customer.houseNumber.trim()
						? { houseNumber: "Enter your house number." }
						: {}),
				})

				return
			}

			goTo("confirm")

			return
		}

		if (asksForTerms && !termsAccepted) {
			setErrors({
				terms:
					"Please accept the Terms of Service and Privacy Policy to place your order.",
			})

			return
		}

		if (!auth) {
			signInToOrder()

			return
		}

		submit()
	}

	// Back from Google with the order they left: place it straight away.
	const placeResumedOrder = useEffectEvent(() => {
		clearDraft(id)
		setResuming(false)
		navigate({ href: stepHref("confirm"), replace: true })
		submit()
	})

	useEffect(() => {
		if (resuming && store && auth) {
			placeResumedOrder()
		}
	}, [resuming, store, auth])

	if (isError) {
		return (
			<Card>
				<CardContent className="py-12 text-center text-muted-foreground">
					We couldn't find this store. Check the link you were sent, or{" "}
					<a
						href="/customer/dashboard"
						className="text-primary underline">
						see all stores
					</a>
					.
				</CardContent>
			</Card>
		)
	}

	if (isLoading || !store) {
		return (
			<div className="space-y-4">
				<Skeleton className="h-24 w-full rounded-xl" />
				<Skeleton className="h-64 w-full rounded-xl" />
			</div>
		)
	}

	const itemErrors = Object.entries(errors)
		.filter(([field]) => field.startsWith("items"))
		.map(([, message]) => message)

	const nextLabel =
		step === "menu"
			? `Continue · ${itemCount} ${itemCount === 1 ? "item" : "items"} · ${kes(total)}`
			: step === "details"
				? "Review order"
				: auth
					? `Place order · ${kes(total)}`
					: "Continue with Google to order"

	return (
		<>
			<Head title={store.name} />

			<form
				id="checkout"
				onSubmit={onSubmit}
				className="space-y-6 pb-24">
				{step === "menu" ? (
					<Link
						href="/customer/dashboard"
						variant="outline"
						size="sm"
						icon={<ArrowLeft className="size-4" />}
						text="All stores"
					/>
				) : (
					<Link
						href={stepHref(previousStep.key)}
						variant="outline"
						size="sm"
						icon={<ArrowLeft className="size-4" />}
						text="Back"
					/>
				)}

				{/* Store Start */}
				{step === "menu" ? (
					<div className="space-y-2">
						<h1 className="text-2xl font-bold">{store.name}</h1>
						<div className="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
							<span className="flex items-center gap-1">
								<MapPin className="size-4" />
								{store.location}
							</span>
							<a
								href={`tel:${store.phone}`}
								className="flex items-center gap-1 text-primary hover:underline">
								<Phone className="size-4" />
								{store.phone}
							</a>
						</div>
						{store.description && (
							<p className="text-sm">{store.description}</p>
						)}
						{!store.isOpen && (
							<p className="rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-sm">
								{store.name} isn't taking orders right now.{" "}
								{opensAtText(store.opensAt)
									? `${opensAtText(store.opensAt)}.`
									: "Check back later."}
							</p>
						)}
						{store.openingHours && (
							<details className="text-sm">
								<summary className="flex cursor-pointer items-center gap-1 text-muted-foreground">
									<Clock className="size-4" />
									Today {hoursText(todaysHours(store.openingHours))}
								</summary>
								<dl className="mt-2 grid max-w-xs grid-cols-2 gap-x-4 gap-y-1">
									{DAYS.map((day) => (
										<Fragment key={day}>
											<dt className="text-muted-foreground">
												{DAY_NAMES[day]}
											</dt>
											<dd className="tabular-nums">
												{hoursText(store.openingHours?.[day])}
											</dd>
										</Fragment>
									))}
								</dl>
							</details>
						)}
					</div>
				) : (
					<div>
						<h1 className="text-xl font-bold">{store.name}</h1>
						<p className="text-sm text-muted-foreground">
							{itemCount} {itemCount === 1 ? "item" : "items"} · {kes(total)}
						</p>
					</div>
				)}
				{/* Store End */}

				{itemCount > 0 && <StepProgress step={step} />}

				{/* Menu Start */}
				{step === "menu" &&
					(categories.length === 0 ? (
						<Card>
							<CardContent className="py-10 text-center text-muted-foreground">
								Nothing on the menu right now.
							</CardContent>
						</Card>
					) : (
						categories.map(([category, items]) => (
							<section
								key={category}
								className="space-y-2">
								<h2 className="text-lg font-bold tracking-wide text-foreground uppercase">
									{category}
								</h2>
								<Card className="gap-0 py-0">
									{items.map((item, index) => (
										<Fragment key={item.id}>
											{/* A subcategory's heading (Rice under Main course), before its first dish. */}
											{item.subcategory &&
												item.subcategory !== items[index - 1]?.subcategory && (
													<p className="px-4 pt-3 pb-1 text-sm font-semibold text-primary">
														{item.subcategory}
													</p>
												)}
											<div className="flex items-center gap-3 p-4">
												{item.image ? (
													<img
														src={item.image}
														alt={item.name}
														loading="lazy"
														className="size-20 shrink-0 rounded-lg object-cover"
													/>
												) : (
													<span className="flex size-20 shrink-0 items-center justify-center rounded-lg bg-secondary text-primary/60">
														<UtensilsCrossed className="size-7" />
													</span>
												)}
												<div className="min-w-0 flex-1">
													<p className="font-medium">{item.name}</p>
													{item.description && (
														<p className="text-sm text-muted-foreground">
															{item.description}
														</p>
													)}
													<p className="mt-1 text-sm font-semibold tabular-nums">
														{kes(item.price)}
													</p>
												</div>
												<QuantityStepper
													item={item}
													quantity={cart[item.id] ?? 0}
													disabled={!store.isOpen}
													onChange={(quantity) =>
														setQuantity(item.id, quantity)
													}
												/>
											</div>
										</Fragment>
									))}
								</Card>
							</section>
						))
					))}
				{/* Menu End */}

				{/* Details Start */}
				{step === "details" && (
					<Card>
						<CardContent className="space-y-5">
							{fulfilments.length > 1 ? (
								<div className="space-y-2">
									<p className="text-sm font-medium">How do you want it?</p>
									{/* Fulfilment Start */}
									<ToggleGroup
										type="single"
										variant="outline"
										value={fulfilment}
										onValueChange={(value) =>
											value && setFulfilmentChoice(value as Fulfilment)
										}
										className="w-full">
										<ToggleGroupItem
											value="delivery"
											className={CHOSEN_TOGGLE}>
											<Bike className="size-4" />
											Delivery
										</ToggleGroupItem>
										<ToggleGroupItem
											value="pickup"
											className={CHOSEN_TOGGLE}>
											<Store className="size-4" />
											Pickup
										</ToggleGroupItem>
									</ToggleGroup>
									{/* Fulfilment End */}
									{errors.fulfilment && (
										<p className="text-sm text-destructive">
											{errors.fulfilment}
										</p>
									)}
									{fulfilment === "pickup" && (
										<p className="text-sm text-muted-foreground">
											Collect your order from {store.name} at {store.location}.
										</p>
									)}
								</div>
							) : (
								fulfilment === "pickup" && (
									<p className="text-sm text-muted-foreground">
										Pickup only: collect your order from {store.name} at{" "}
										{store.location}.
									</p>
								)
							)}

							{asksForPhone && (
								<>
									{/* Phone Start */}
									<Input
										label="Phone (e.g. 0712 345 678)"
										type="tel"
										inputMode="tel"
										autoComplete="tel"
										value={customer.customerPhone}
										onChange={(event) =>
											setField("customerPhone", event.target.value)
										}
										error={errors.customerPhone}
										helperText="So the store can reach you. Saved to your profile for next time."
										required
									/>
									{/* Phone End */}
								</>
							)}

							{fulfilment === "delivery" && (
								<>
									{/* House Number Start */}
									<Input
										label="House number (e.g. C12)"
										value={customer.houseNumber}
										onChange={(event) =>
											setField("houseNumber", event.target.value)
										}
										error={errors.houseNumber}
										required
									/>
									{/* House Number End */}
								</>
							)}

							{/* Notes Start */}
							<Textarea
								label="Notes (optional, e.g. no onions, call when outside)"
								value={notes}
								rows={2}
								onChange={(event) => setNotes(event.target.value)}
								error={errors.notes}
							/>
							{/* Notes End */}

							<div className="space-y-2">
								<p className="text-sm font-medium">
									{fulfilment === "pickup"
										? "Pay on pickup with"
										: "Pay on delivery with"}
								</p>
								{/* Payment Method Start */}
								<ToggleGroup
									type="single"
									variant="outline"
									value={paymentMethod}
									onValueChange={(value) => value && setPaymentMethod(value)}
									className="w-full">
									<ToggleGroupItem
										value="mpesa"
										className={CHOSEN_TOGGLE}>
										M-Pesa
									</ToggleGroupItem>
									<ToggleGroupItem
										value="cash"
										className={CHOSEN_TOGGLE}>
										Cash
									</ToggleGroupItem>
								</ToggleGroup>
								{/* Payment Method End */}
								{errors.paymentMethod && (
									<p className="text-sm text-destructive">
										{errors.paymentMethod}
									</p>
								)}
							</div>
						</CardContent>
					</Card>
				)}
				{/* Details End */}

				{/* Confirm Start */}
				{step === "confirm" && (
					<Card>
						<CardContent className="space-y-5">
							<dl className="space-y-2 text-sm">
								<SummaryRow
									label={fulfilment === "pickup" ? "Pickup" : "Delivery"}
									value={
										fulfilment === "pickup"
											? `${store.name}, ${store.location}`
											: `House ${customer.houseNumber}`
									}
								/>
								<SummaryRow
									label="Phone"
									value={customer.customerPhone || profilePhone}
								/>
								<SummaryRow
									label="Pay with"
									value={paymentMethod === "cash" ? "Cash" : "M-Pesa"}
								/>
								{notes && (
									<SummaryRow
										label="Notes"
										value={notes}
									/>
								)}
							</dl>

							<ul className="space-y-1 border-t pt-4 text-sm">
								{lines.map((line) => (
									<li
										key={line.item.id}
										className="flex justify-between gap-2">
										<span>
											{line.quantity}×{" "}
											{line.item.subcategory
												? `${line.item.subcategory} · ${line.item.name}`
												: line.item.name}
										</span>
										<span className="tabular-nums">
											{kes(line.item.price * line.quantity)}
										</span>
									</li>
								))}
								{fulfilment === "delivery" && (
									<li className="flex justify-between gap-2 border-t pt-2 text-muted-foreground">
										<span>Delivery fee</span>
										<span className="tabular-nums">
											{deliveryFee > 0 ? kes(deliveryFee) : "Free"}
										</span>
									</li>
								)}
								<li
									className={cn(
										"flex justify-between gap-2 text-muted-foreground",
										fulfilment === "pickup" && "border-t pt-2"
									)}>
									<span>Service fee</span>
									<span className="tabular-nums">
										{serviceFee > 0 ? kes(serviceFee) : "Free"}
									</span>
								</li>
								<li className="flex justify-between gap-2 border-t pt-2 font-semibold">
									<span>Total</span>
									<span className="tabular-nums">{kes(total)}</span>
								</li>
							</ul>
							{itemErrors.length > 0 && (
								<p className="text-sm text-destructive">{itemErrors[0]}</p>
							)}

							{asksForTerms && (
								<>
									{/* Terms Start */}
									<TermsConsent
										id="order-terms"
										checked={termsAccepted}
										onCheckedChange={(checked) => {
											setTermsAccepted(checked)
											setErrors((current) => ({ ...current, terms: "" }))
										}}
										error={errors.terms}
									/>
									{/* Terms End */}
								</>
							)}

							{auth ? (
								<p className="text-center text-sm text-muted-foreground">
									Ordering as {auth.name} ({auth.email}
									{profilePhone && `, ${profilePhone}`})
								</p>
							) : (
								<div className="space-y-2">
									<p className="text-center text-sm text-muted-foreground">
										Sign in with Google to place your order. We'll bring you
										straight back to it.
									</p>
									<LegalLinks notice="By continuing, you agree to our" />
								</div>
							)}
						</CardContent>
					</Card>
				)}
				{/* Confirm End */}
			</form>

			{itemCount > 0 && (
				// Floats above the bottom nav on phones, and clear of the sidebar on wider
				// screens. The help button moves up above it (see SupportButton).
				<div className="pointer-events-none fixed inset-x-0 bottom-28 z-30 px-3 md:bottom-6 md:pl-[calc(var(--sidebar-width)+0.75rem)]">
					<div className="pointer-events-auto mx-auto max-w-3xl rounded-md shadow-lg">
						<Button
							type="submit"
							form="checkout"
							size="lg"
							className="w-full"
							disabled={
								!store.isOpen ||
								(step === "confirm" && (placeOrder.isPending || redirecting))
							}>
							{step === "menu" && <ShoppingBag className="size-4" />}
							{step === "confirm" &&
								!auth &&
								(redirecting ? <Spinner /> : <GoogleIcon />)}
							<span className="truncate">{nextLabel}</span>
							{step !== "confirm" && <ArrowRight className="size-4" />}
							{placeOrder.isPending && <Spinner />}
						</Button>
					</div>
				</div>
			)}
		</>
	)
}
