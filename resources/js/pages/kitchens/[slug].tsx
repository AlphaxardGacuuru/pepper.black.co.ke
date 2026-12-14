import { useMemo, useState, type FormEvent } from "react"
import { useNavigate } from "@tanstack/react-router"
import { MapPin, Minus, Phone, Plus, ShoppingBag } from "lucide-react"
import { kes } from "@/components/kitchens/amounts"
import TermsConsent from "@/components/legal/terms-consent"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Skeleton } from "@/components/ui/skeleton"
import { Spinner } from "@/components/ui/spinner"
import { Textarea } from "@/components/ui/textarea"
import { ToggleGroup, ToggleGroupItem } from "@/components/ui/toggle-group"
import { Head } from "@/lib/spa"
import toast from "@/lib/toast"
import { errorMessage, fieldErrors, type FieldErrors } from "@/queries/kitchens"
import {
	CUSTOMER_STORAGE_KEY,
	usePlaceOrder,
	usePublicKitchen,
	type PublicMenuItem,
} from "@/queries/public"

type Customer = {
	customerName: string
	customerPhone: string
	customerEmail: string
	houseNumber: string
}

const EMPTY_CUSTOMER: Customer = {
	customerName: "",
	customerPhone: "",
	customerEmail: "",
	houseNumber: "",
}

/** The details from this browser's last order, so regulars don't retype them. */
function storedCustomer(): Customer {
	try {
		const raw = window.localStorage.getItem(CUSTOMER_STORAGE_KEY)

		return raw ? { ...EMPTY_CUSTOMER, ...(JSON.parse(raw) as Customer) } : EMPTY_CUSTOMER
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
				variant="outline"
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
				variant="outline"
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
				variant="outline"
				className="size-8"
				disabled={disabled || quantity >= 50}
				aria-label={`One more ${item.name}`}
				onClick={() => onChange(quantity + 1)}>
				<Plus className="size-4" />
			</Button>
		</div>
	)
}

/** A kitchen's menu: pick dishes, say who and where, place the order. */
export default function KitchenMenuPage({ slug }: { slug: string }) {
	const navigate = useNavigate()
	const { data: kitchen, isLoading, isError } = usePublicKitchen(slug)
	const placeOrder = usePlaceOrder(slug)

	const [cart, setCart] = useState<Record<string, number>>({})
	const [customer, setCustomer] = useState<Customer>(storedCustomer)
	const [notes, setNotes] = useState("")
	const [paymentMethod, setPaymentMethod] = useState("mpesa")
	const [errors, setErrors] = useState<FieldErrors>({})
	const [termsAccepted, setTermsAccepted] = useState(false)

	const categories = useMemo(
		() =>
			Object.entries(
				(kitchen?.menuItems ?? []).reduce<Record<string, PublicMenuItem[]>>(
					(groups, item) => ({
						...groups,
						[item.category ?? "Menu"]: [
							...(groups[item.category ?? "Menu"] ?? []),
							item,
						],
					}),
					{}
				)
			),
		[kitchen]
	)

	const lines = (kitchen?.menuItems ?? [])
		.filter((item) => (cart[item.id] ?? 0) > 0)
		.map((item) => ({ item, quantity: cart[item.id] }))

	const itemCount = lines.reduce((total, line) => total + line.quantity, 0)
	const subtotal = lines.reduce(
		(total, line) => total + line.item.price * line.quantity,
		0
	)
	const total = subtotal + (kitchen?.deliveryFee ?? 0)

	const setQuantity = (id: string, quantity: number) =>
		setCart((current) => ({ ...current, [id]: Math.max(0, quantity) }))

	const setField = (field: keyof Customer, value: string) =>
		setCustomer((current) => ({ ...current, [field]: value }))

	const onSubmit = (event: FormEvent) => {
		event.preventDefault()

		if (!termsAccepted) {
			setErrors({
				terms: "Please accept the Terms of Service and Privacy Policy to place your order.",
			})

			return
		}

		setErrors({})

		placeOrder.mutate(
			{
				...customer,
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
					navigate({ href: `/orders/${response.data.id}` })
				},
				onError: (error) => {
					setErrors(fieldErrors(error))
					toast.error("Couldn't place your order", {
						description: errorMessage(error, "Please check your details."),
					})
				},
			}
		)
	}

	if (isError) {
		return (
			<Card>
				<CardContent className="py-12 text-center text-muted-foreground">
					We couldn't find this kitchen. Check the link you were sent.
				</CardContent>
			</Card>
		)
	}

	if (isLoading || !kitchen) {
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

	return (
		<>
			<Head title={kitchen.name} />

			<div className="space-y-6 pb-24">
				{/* Kitchen Start */}
				<div className="space-y-2">
					<h1 className="text-2xl font-bold">{kitchen.name}</h1>
					<div className="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
						<span className="flex items-center gap-1">
							<MapPin className="size-4" />
							{kitchen.location}
						</span>
						<a
							href={`tel:${kitchen.phone}`}
							className="flex items-center gap-1 text-primary hover:underline">
							<Phone className="size-4" />
							{kitchen.phone}
						</a>
					</div>
					{kitchen.description && (
						<p className="text-sm">{kitchen.description}</p>
					)}
					{!kitchen.isOpen && (
						<p className="rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-sm">
							{kitchen.name} isn't taking orders right now. Check back later.
						</p>
					)}
				</div>
				{/* Kitchen End */}

				{/* Menu Start */}
				{categories.length === 0 ? (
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
							<h2 className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
								{category}
							</h2>
							<Card className="gap-0 divide-y py-0">
								{items.map((item) => (
									<div
										key={item.id}
										className="flex items-center gap-3 p-4">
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
											disabled={!kitchen.isOpen}
											onChange={(quantity) => setQuantity(item.id, quantity)}
										/>
									</div>
								))}
							</Card>
						</section>
					))
				)}
				{/* Menu End */}

				{/* Checkout Start */}
				{itemCount > 0 && (
					<Card id="checkout">
						<CardHeader>
							<CardTitle>Your order</CardTitle>
						</CardHeader>
						<CardContent>
							<form
								onSubmit={onSubmit}
								className="space-y-5">
								<ul className="space-y-1 text-sm">
									{lines.map((line) => (
										<li
											key={line.item.id}
											className="flex justify-between gap-2">
											<span>
												{line.quantity}× {line.item.name}
											</span>
											<span className="tabular-nums">
												{kes(line.item.price * line.quantity)}
											</span>
										</li>
									))}
									{kitchen.deliveryFee > 0 && (
										<li className="flex justify-between gap-2 text-muted-foreground">
											<span>Delivery</span>
											<span className="tabular-nums">
												{kes(kitchen.deliveryFee)}
											</span>
										</li>
									)}
									<li className="flex justify-between gap-2 border-t pt-2 font-semibold">
										<span>Total</span>
										<span className="tabular-nums">{kes(total)}</span>
									</li>
								</ul>
								{itemErrors.length > 0 && (
									<p className="text-sm text-destructive">{itemErrors[0]}</p>
								)}

								<div className="grid gap-4 sm:grid-cols-2">
									{/* Name Start */}
									<Input
										label="Your name"
										autoComplete="name"
										value={customer.customerName}
										onChange={(event) =>
											setField("customerName", event.target.value)
										}
										error={errors.customerName}
										required
									/>
									{/* Name End */}
									{/* House Number Start */}
									<Input
										label="House number"
										value={customer.houseNumber}
										onChange={(event) =>
											setField("houseNumber", event.target.value)
										}
										error={errors.houseNumber}
										placeholder="e.g. C12"
										required
									/>
									{/* House Number End */}
									{/* Phone Start */}
									<Input
										label="Phone"
										type="tel"
										inputMode="tel"
										autoComplete="tel"
										value={customer.customerPhone}
										onChange={(event) =>
											setField("customerPhone", event.target.value)
										}
										error={errors.customerPhone}
										placeholder="0712 345 678"
										required
									/>
									{/* Phone End */}
									{/* Email Start */}
									<Input
										label="Email (optional)"
										type="email"
										autoComplete="email"
										value={customer.customerEmail}
										onChange={(event) =>
											setField("customerEmail", event.target.value)
										}
										error={errors.customerEmail}
										helperText="For a receipt and updates on your order."
									/>
									{/* Email End */}
								</div>

								{/* Notes Start */}
								<Textarea
									label="Notes (optional)"
									value={notes}
									rows={2}
									onChange={(event) => setNotes(event.target.value)}
									error={errors.notes}
									placeholder="No onions, extra pili pili, call when outside..."
								/>
								{/* Notes End */}

								<div className="space-y-2">
									<p className="text-sm font-medium">Pay on delivery with</p>
									{/* Payment Method Start */}
									<ToggleGroup
										type="single"
										variant="outline"
										value={paymentMethod}
										onValueChange={(value) => value && setPaymentMethod(value)}
										className="w-full">
										<ToggleGroupItem
											value="mpesa"
											className="flex-1">
											M-Pesa
										</ToggleGroupItem>
										<ToggleGroupItem
											value="cash"
											className="flex-1">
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

								<Button
									type="submit"
									size="lg"
									className="w-full"
									disabled={placeOrder.isPending || !kitchen.isOpen}>
									Place order · {kes(total)}
									{placeOrder.isPending && <Spinner />}
								</Button>
							</form>
						</CardContent>
					</Card>
				)}
				{/* Checkout End */}
			</div>

			{itemCount > 0 && (
				<div className="fixed inset-x-0 bottom-0 z-20 border-t bg-background/95 p-3 backdrop-blur">
					<div className="mx-auto max-w-3xl">
						<Button
							type="button"
							size="lg"
							className="w-full"
							onClick={() =>
								document
									.getElementById("checkout")
									?.scrollIntoView({ behavior: "smooth" })
							}>
							<ShoppingBag className="size-4" />
							{itemCount} {itemCount === 1 ? "item" : "items"} · {kes(total)}
						</Button>
					</div>
				</div>
			)}
		</>
	)
}
