import { useState } from "react"
import { ChevronRight, MapPin, Store } from "lucide-react"
import { kes } from "@/components/stores/amounts"
import { useDebouncedValue } from "@/components/super/use-debounced-value"
import { Card, CardContent } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { opensAtText } from "@/lib/opening-hours"
import { Head } from "@/lib/spa"
import { cn } from "@/lib/utils"
import { usePublicStores } from "@/queries/public"

/** The customer portal's home: every store, open ones first; tap one to see its menu and order. Open to guests. */
export default function CustomerDashboardPage() {
	const [searchQuery, setSearchQuery] = useState("")
	const search = useDebouncedValue(searchQuery)
	const { data: stores, isLoading } = usePublicStores(search)

	return (
		<>
			<Head title="Stores" />

			<div className="space-y-6">
				<div className="space-y-1">
					<h1 className="text-2xl font-bold">Stores</h1>
					<p className="text-sm text-muted-foreground">
						Pick a store to see what's on today and order.
					</p>
				</div>

				{/* Search Start */}
				<Input
					type="search"
					label="Search (store name or area)"
					value={searchQuery}
					onChange={(event) => setSearchQuery(event.target.value)}
				/>
				{/* Search End */}

				{isLoading ? (
					<div className="space-y-3">
						{Array.from({ length: 4 }).map((_, index) => (
							<Skeleton
								key={index}
								className="h-24 w-full rounded-xl"
							/>
						))}
					</div>
				) : !stores?.length ? (
					<Card>
						<CardContent className="py-10 text-center text-muted-foreground">
							{search
								? `No store matches "${search}".`
								: "No stores yet. Check back soon."}
						</CardContent>
					</Card>
				) : (
					<div className="space-y-3">
						{stores.map((store) => (
							<Link
								key={store.id}
								href={`/customer/stores/${store.id}`}
								variant="unstyled"
								className="block normal-case">
								<Card
									className={cn(
										"py-4 transition-colors hover:border-primary/50",
										!store.isOpen && "opacity-70"
									)}>
									<CardContent className="flex items-center gap-4">
										<span className="flex size-14 shrink-0 items-center justify-center rounded-xl bg-secondary text-primary">
											<Store className="size-6" />
										</span>
										<div className="min-w-0 flex-1 space-y-1">
											<div className="flex flex-wrap items-center gap-2">
												<p className="font-semibold">{store.name}</p>
												<span
													className={cn(
														"rounded-full px-2 py-0.5 text-xs font-medium",
														store.isOpen
															? "bg-primary/10 text-primary"
															: "bg-muted text-muted-foreground"
													)}>
													{store.isOpen
														? "Open"
														: (opensAtText(store.opensAt) ?? "Closed")}
												</span>
											</div>
											<p className="flex items-center gap-1 truncate text-sm text-muted-foreground">
												<MapPin className="size-3.5 shrink-0" />
												{store.location}
											</p>
											<p className="text-xs text-muted-foreground">
												{[
													`${store.itemsCount} ${store.itemsCount === 1 ? "dish" : "dishes"}`,
													store.offersDelivery &&
														(store.deliveryFee > 0
															? `Delivery ${kes(store.deliveryFee)}`
															: "Free delivery"),
													store.offersPickup && "Pickup",
												]
													.filter(Boolean)
													.join(" · ")}
											</p>
										</div>
										<ChevronRight className="size-5 shrink-0 text-muted-foreground" />
									</CardContent>
								</Card>
							</Link>
						))}
					</div>
				)}
			</div>
		</>
	)
}
