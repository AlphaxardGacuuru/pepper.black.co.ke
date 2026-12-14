import LegalDocument, { type LegalSection } from "@/components/legal/legal-document"
import { LEGAL } from "@/lib/legal"

const sections: LegalSection[] = [
	{
		id: "about",
		title: "About these terms",
		body: (
			<>
				<p>
					These Terms of Service ("Terms") are a binding agreement between you and{" "}
					{LEGAL.operator} ("we", "us"), the operator of {LEGAL.appName} at{" "}
					<a href={LEGAL.website}>{LEGAL.website}</a> and its apps (the "Service").
					By placing an order, creating an account, continuing with Google or
					otherwise using the Service, you accept these Terms and our{" "}
					<a href="/privacy">Privacy Policy</a>. If you do not agree, do not use the
					Service.
				</p>
				<p>
					These Terms are governed by the laws of Kenya, including the Consumer
					Protection Act, 2012, the Data Protection Act, 2019 and the Computer
					Misuse and Cybercrimes Act, 2018. Nothing in these Terms takes away rights
					you have under those laws that cannot be waived.
				</p>
			</>
		),
	},
	{
		id: "service",
		title: "What Black Pepper is",
		body: (
			<>
				<p>
					{LEGAL.appName} is a technology platform. It lets independent kitchens
					("Kitchens") publish their menus and receive orders, and lets customers
					order from them through a Kitchen's page without creating an account.
				</p>
				<p>
					We do not prepare, sell or deliver food. When you order, the contract of
					sale for the food and its delivery is between you and the Kitchen. The
					Kitchen sets its menu, prices and delivery fee, prepares and delivers
					your order and takes your payment. We are not a party to that contract,
					but we provide the tools that make it possible and we expect Kitchens to
					follow the <a href="#kitchens">Rules for Kitchens</a>.
				</p>
			</>
		),
	},
	{
		id: "ordering",
		title: "Ordering as a customer",
		body: (
			<>
				<ul>
					<li>
						Give your real name, a phone number the Kitchen can reach you on, and
						accurate delivery details (such as your house number). An email address
						is optional and is used for your receipt and order updates.
					</li>
					<li>
						Placing an order is an offer to buy from the Kitchen. The Kitchen may
						accept it, or decline or cancel it (for example if an item has run out
						or it cannot deliver to you). You can follow the order's progress on
						its tracking page.
					</li>
					<li>
						Anyone with your order's tracking link can see its status, the items,
						your name, house number and notes. Keep the link to yourself.
					</li>
					<li>
						To change or cancel an order, contact the Kitchen directly using the
						phone number shown on the order page, as soon as possible. Once the
						Kitchen has started preparing your food it may not be able to cancel.
					</li>
					<li>
						Do not place fake or prank orders, or orders you do not intend to pay
						for.
					</li>
				</ul>
			</>
		),
	},
	{
		id: "payment",
		title: "Prices, delivery fees and payment",
		body: (
			<>
				<p>
					Prices and the Kitchen's delivery fee are shown in Kenya Shillings (KES)
					before you place your order, and your order total includes both. The
					Kitchen is responsible for its prices and for any taxes that apply to
					them.
				</p>
				<p>
					You pay the Kitchen on delivery, in cash or by M-Pesa, as you chose when
					ordering. Payments do not go through {LEGAL.appName} and we never receive
					or hold your money. Any refund, change or receipt for a payment is a
					matter between you and the Kitchen.
				</p>
			</>
		),
	},
	{
		id: "food",
		title: "Food safety and allergies",
		body: (
			<>
				<p>
					Each Kitchen is solely responsible for the food it sells, including its
					safety, hygiene, quality, ingredients, labelling, allergen information,
					portion sizes and how it is packed and delivered.
				</p>
				<p>
					If you have a food allergy, intolerance or other dietary need, contact
					the Kitchen before you order to confirm what is in a dish. Menu
					descriptions are written by the Kitchen and we do not check them.
				</p>
			</>
		),
	},
	{
		id: "problems",
		title: "If something goes wrong with an order",
		body: (
			<>
				<p>
					If your order is late, wrong, incomplete, or you are unhappy with the
					food, contact the Kitchen first using the phone number on your order
					page. The Kitchen is responsible for putting it right.
				</p>
				<p>
					If you cannot resolve it with the Kitchen, email us at{" "}
					<a href={`mailto:${LEGAL.supportEmail}`}>{LEGAL.supportEmail}</a> with
					your order reference. We will look into it and may contact the Kitchen,
					and we may suspend or remove Kitchens that break these Terms. This does
					not affect your rights against the Kitchen under the Consumer Protection
					Act, 2012 or any other law, or your right to report a food safety concern
					to your county public health office.
				</p>
			</>
		),
	},
	{
		id: "accounts",
		title: "Kitchen accounts",
		body: (
			<>
				<p>
					Accounts are for people who run or work in a Kitchen ("Kitchen owners"
					and "staff"). You must be at least 18 years old to create one.
				</p>
				<ul>
					<li>Give accurate information and keep it up to date.</li>
					<li>
						Keep your password and devices secure, and turn on two-factor
						authentication if you can. You are responsible for activity on your
						account. Tell us at once at{" "}
						<a href={`mailto:${LEGAL.supportEmail}`}>{LEGAL.supportEmail}</a> if
						you think it has been compromised.
					</li>
					<li>
						Kitchen owners are responsible for the staff they add to their Kitchens,
						for the access they give them, and for removing access when someone
						leaves.
					</li>
				</ul>
			</>
		),
	},
	{
		id: "kitchens",
		title: "Rules for Kitchens",
		body: (
			<>
				<p>If you list a Kitchen on {LEGAL.appName}, you agree that you will:</p>
				<ul>
					<li>
						operate lawfully and hold, and keep valid, every licence and permit
						your business needs, such as your county single business permit, food
						hygiene or public health licence, and medical certificates for food
						handlers;
					</li>
					<li>
						comply with food safety and public health laws, including the Food,
						Drugs and Chemical Substances Act and the Public Health Act, and
						prepare, store, pack and deliver food safely;
					</li>
					<li>
						keep your menu, prices, delivery fee, opening status and contact details
						accurate and up to date, mark items unavailable when they run out, and
						honour the prices shown when an order was placed;
					</li>
					<li>
						give customers accurate information about ingredients and allergens
						when they ask;
					</li>
					<li>
						deliver orders as promised, or tell the customer promptly and cancel the
						order if you cannot, and handle complaints and refunds fairly;
					</li>
					<li>
						issue receipts and pay any taxes due on your sales to the Kenya Revenue
						Authority; and
					</li>
					<li>
						handle your customers' personal data lawfully, as described under{" "}
						<a href="#customer-data">Customer data</a>.
					</li>
				</ul>
				<p>
					You agree to compensate us for claims, fines and losses brought against
					us arising from your food, your deliveries, your dealings with your
					customers, or your breach of these Terms or the law.
				</p>
			</>
		),
	},
	{
		id: "content",
		title: "Your content",
		body: (
			<p>
				Kitchens keep ownership of the names, descriptions and other content they
				add to the Service. You grant us a non-exclusive, royalty-free licence to
				host, display and share that content on and in connection with the Service
				(for example on your public Kitchen page) for as long as it is on the
				Service. You confirm you have the right to use it and that it is accurate
				and not misleading.
			</p>
		),
	},
	{
		id: "customer-data",
		title: "Customer data",
		body: (
			<>
				<p>
					Each Kitchen is the data controller for the personal data of the
					customers who order from it, and we process that data on the Kitchen's
					behalf to run the Service, as explained in our{" "}
					<a href="/privacy">Privacy Policy</a>. As a Kitchen, you must:
				</p>
				<ul>
					<li>
						use customer names, phone numbers, emails and addresses only to
						prepare, deliver and follow up on their orders, and not for marketing
						without their consent;
					</li>
					<li>
						not sell, share or copy customer data outside the Service, except where
						the law requires;
					</li>
					<li>
						give access only to staff who need it, and keep the devices you use
						secure; and
					</li>
					<li>
						comply with the Data Protection Act, 2019, including registering with
						the Office of the Data Protection Commissioner where the law requires
						it and responding to customers who ask about their data.
					</li>
				</ul>
			</>
		),
	},
	{
		id: "acceptable-use",
		title: "Acceptable use",
		body: (
			<>
				<p>You must not use the Service to:</p>
				<ul>
					<li>sell anything illegal, unsafe or that you are not licensed to sell;</li>
					<li>mislead customers, or post false or offensive content;</li>
					<li>harass, threaten or discriminate against anyone;</li>
					<li>send spam, or commit a scam or fraud; or</li>
					<li>
						introduce malware, or try to break, overload, scrape or gain
						unauthorised access to the Service or other accounts.
					</li>
				</ul>
				<p>
					We may remove content and restrict, suspend or close accounts and
					Kitchens that break these rules or the law, and we may report illegal
					activity to the authorities.
				</p>
			</>
		),
	},
	{
		id: "fees",
		title: "Fees",
		body: (
			<p>
				Customers do not pay us anything to use the Service. If we introduce fees
				for Kitchens, we will tell you the price and terms in advance, and you can
				choose whether to continue.
			</p>
		),
	},
	{
		id: "termination",
		title: "Suspension and closing your account",
		body: (
			<>
				<p>
					You can delete your account at any time from Settings. Deleting a Kitchen
					owner's account permanently deletes the Kitchens it owns, with their
					menus and order history, so keep any records you need (for example for
					tax purposes) before you delete it.
				</p>
				<p>
					We may suspend or close an account or Kitchen if you break these Terms,
					if required by law, or to protect customers, Kitchens or the Service.
					Where reasonable, we will tell you why and give you a chance to respond.
				</p>
			</>
		),
	},
	{
		id: "liability",
		title: "Disclaimers and liability",
		body: (
			<>
				<p>
					The Service is provided "as is" and "as available". We work to keep it
					running and secure, but we do not promise it will be uninterrupted or
					error free, or that an order will reach a Kitchen at a particular time.
				</p>
				<p>
					Because we do not sell, prepare or deliver food or take payments, we are
					not responsible for the food, its safety or quality, delivery, payment,
					or anything else a Kitchen does or fails to do. Kitchens are independent
					businesses, not our employees or agents.
				</p>
				<p>
					To the extent the law allows, we are not liable for indirect or
					consequential loss, loss of profits, or loss of data, and our total
					liability to you for any claim is limited to the amount you paid us in
					the 12 months before the claim. Nothing in these Terms limits liability
					for fraud, for death or personal injury caused by our negligence, or any
					liability that cannot be limited under Kenyan law.
				</p>
			</>
		),
	},
	{
		id: "changes",
		title: "Changes to the Service and these Terms",
		body: (
			<p>
				We may update these Terms to reflect changes to the Service or the law. We
				will post the new version here, update the date above and, for material
				changes, notify account holders in the app or by email before they take
				effect. If you keep using the Service after that, you accept the updated
				Terms.
			</p>
		),
	},
	{
		id: "law",
		title: "Governing law and disputes",
		body: (
			<p>
				These Terms are governed by the laws of Kenya. If you have a complaint
				about the Service, contact us first and we will try to resolve it within
				30 days. Any dispute we cannot resolve will be decided by the courts of
				Kenya.
			</p>
		),
	},
	{
		id: "contact",
		title: "Contact us",
		body: (
			<p>
				Questions about these Terms: email{" "}
				<a href={`mailto:${LEGAL.supportEmail}`}>{LEGAL.supportEmail}</a>.
			</p>
		),
	},
]

export default function Terms() {
	return (
		<LegalDocument
			title="Terms of Service"
			intro={
				<p>
					Please read these Terms carefully. They explain your rights and
					obligations when you order food from a Kitchen, or run a Kitchen, on{" "}
					{LEGAL.appName}.
				</p>
			}
			sections={sections}
		/>
	)
}
