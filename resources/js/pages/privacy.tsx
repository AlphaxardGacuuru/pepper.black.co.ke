import LegalDocument, { type LegalSection } from "@/components/legal/legal-document"
import { LEGAL } from "@/lib/legal"

const sections: LegalSection[] = [
	{
		id: "who-we-are",
		title: "Who we are and our role",
		body: (
			<>
				<p>
					{LEGAL.appName} is operated by {LEGAL.operator} in Kenya. We process
					personal data in line with the Data Protection Act, 2019 and its
					regulations. For anything about your data, email{" "}
					<a href={`mailto:${LEGAL.privacyEmail}`}>{LEGAL.privacyEmail}</a>.
				</p>
				<ul>
					<li>
						<strong>Kitchen owners and staff:</strong> we are the data controller
						for your account data.
					</li>
					<li>
						<strong>Customers:</strong> the Kitchen you order from is the data
						controller for your order details. We process them on the Kitchen's
						behalf, as its data processor, so it can receive and deliver your
						order. We also act as a controller for a small part of that data where
						we need it to keep the Service secure, prevent abuse and meet our legal
						obligations.
					</li>
				</ul>
			</>
		),
	},
	{
		id: "data-we-collect",
		title: "Data we collect",
		body: (
			<>
				<p>
					<strong>Order data (customers):</strong> your name, phone number, email
					address (optional), house number or delivery details, notes, the items
					you ordered, your chosen payment method (cash or M-Pesa), whether the
					Kitchen has marked the order paid, the order's status and times, and
					when you accepted our Terms. You do not need an account to order, and we
					never receive your payment or M-Pesa details because you pay the Kitchen
					directly.
				</p>
				<p>
					<strong>Account data (Kitchen owners and staff):</strong> your name,
					email address, password (stored only as a secure hash), phone number,
					gender, profile photo, the Kitchens and roles you belong to,
					notification settings, who invited you (referrals) and when you accepted
					our Terms. If you continue with Google, we receive your name, email
					address, profile photo and Google account ID.
				</p>
				<p>
					<strong>Kitchen data:</strong> each Kitchen's name, location, phone
					number, description, menu, prices, delivery fee and opening status.
				</p>
				<p>
					<strong>Support:</strong> support tickets you send us and any files you
					attach.
				</p>
				<p>
					<strong>Usage and device data:</strong> IP address and browser or device
					details (user agent) for log in sessions, and push notification
					subscriptions for the devices where you turn notifications on.
				</p>
				<p>
					Please do not put more personal information in order notes than the
					Kitchen needs. If you mention a health condition, such as an allergy, it
					is shared with the Kitchen only so it can prepare your order.
				</p>
			</>
		),
	},
	{
		id: "how-we-use",
		title: "How we use data and our legal bases",
		body: (
			<ul>
				<li>
					<strong>To take and deliver orders</strong> (performance of the contract
					between you and the Kitchen, and of our contract with the Kitchen):
					passing your order to the Kitchen, showing it on the Kitchen's order
					screens, sending you a receipt and status updates if you gave an email
					address, and showing your order's progress on its tracking page.
				</li>
				<li>
					<strong>To provide Kitchen accounts</strong> (performance of our
					contract with you): creating and securing your account, managing
					Kitchens, menus, staff and orders, and sending order notifications.
				</li>
				<li>
					<strong>To keep the Service safe</strong> (legitimate interests):
					securing accounts, preventing fraud, fake orders and abuse, and enforcing
					our Terms.
				</li>
				<li>
					<strong>To improve the Service</strong> (legitimate interests): fixing
					errors and monitoring performance.
				</li>
				<li>
					<strong>To meet legal obligations:</strong> keeping records of consent
					and responding to lawful requests.
				</li>
				<li>
					<strong>With your consent:</strong> push notifications and optional
					emails. You can withdraw consent at any time in Settings, through the
					unsubscribe link in an email, or in your browser.
				</li>
			</ul>
		),
	},
	{
		id: "who-can-see",
		title: "Who can see your data",
		body: (
			<ul>
				<li>
					The owner and staff of the Kitchen you order from can see your full
					order, including your name, phone number, email address and house
					number.
				</li>
				<li>
					Anyone with your order's tracking link can see its status, items,
					totals, your name, house number and notes, but not your phone number or
					email address.
				</li>
				<li>
					A Kitchen's public page shows its name, location, phone number,
					description and menu to anyone.
				</li>
			</ul>
		),
	},
	{
		id: "sharing",
		title: "Who we share data with",
		body: (
			<>
				<p>
					We do not sell personal data. Apart from the Kitchen you order from, we
					share data only with service providers who process it for us under
					contract, and only as needed:
				</p>
				<ul>
					<li>Google, for Google sign-in;</li>
					<li>Mailgun, to send emails;</li>
					<li>
						browser push services (such as Google, Apple and Mozilla), to deliver
						push notifications;
					</li>
					<li>
						our cloud hosting provider, which hosts the servers that run the
						Service, including the real-time service that updates Kitchen order
						screens; and
					</li>
					<li>Bunny Fonts, which serves the fonts used by the app.</li>
				</ul>
				<p>
					We may also disclose data when required by law, a court order or a
					lawful request from a public authority, or to protect the rights and
					safety of our users or the public.
				</p>
			</>
		),
	},
	{
		id: "transfers",
		title: "Transfers outside Kenya",
		body: (
			<p>
				Some of our providers store or process data outside Kenya, for example in
				the European Union or the United States. When we transfer data abroad we
				do so in line with Part VI of the Data Protection Act, 2019, relying on
				providers that offer appropriate safeguards for personal data.
			</p>
		),
	},
	{
		id: "retention",
		title: "How long we keep data",
		body: (
			<ul>
				<li>
					Orders: for as long as the Kitchen's account is open, so the Kitchen can
					keep its records, unless the Kitchen or the law requires them to be
					deleted sooner. Orders are deleted when the Kitchen is deleted.
				</li>
				<li>
					Account data: for as long as your account is open. When you delete your
					account we delete it, together with any Kitchens you own and their
					orders, except where we must keep something by law.
				</li>
				<li>
					Security and log in records: up to 12 months, unless needed to
					investigate an incident.
				</li>
				<li>Backups are overwritten on a rolling basis.</li>
			</ul>
		),
	},
	{
		id: "security",
		title: "How we protect data",
		body: (
			<p>
				We use encryption in transit (HTTPS), hashed passwords, optional two-factor
				authentication, role-based access so staff only see their own Kitchens,
				unguessable order tracking links and monitoring to protect data. No system
				is perfectly secure. If a breach is likely to put you at risk, we will
				notify you, the affected Kitchens and the Office of the Data Protection
				Commissioner as the law requires.
			</p>
		),
	},
	{
		id: "rights",
		title: "Your rights",
		body: (
			<>
				<p>Under the Data Protection Act, 2019 you have the right to:</p>
				<ul>
					<li>be informed of how your data is used;</li>
					<li>access the personal data held about you;</li>
					<li>have inaccurate or misleading data corrected;</li>
					<li>have your data deleted;</li>
					<li>object to or restrict processing of your data;</li>
					<li>receive your data in a portable format; and</li>
					<li>withdraw consent where it is relied on.</li>
				</ul>
				<p>
					Kitchen owners and staff can update most details and delete their
					account in Settings. Customers can ask the Kitchen they ordered from, or
					email us and we will pass the request on or help the Kitchen deal with
					it. For anything else, email{" "}
					<a href={`mailto:${LEGAL.privacyEmail}`}>{LEGAL.privacyEmail}</a>. We
					will respond within the time the law requires. If you are not satisfied,
					you can complain to the Office of the Data Protection Commissioner at{" "}
					<a
						href="https://www.odpc.go.ke"
						target="_blank"
						rel="noreferrer">
						www.odpc.go.ke
					</a>
					.
				</p>
			</>
		),
	},
	{
		id: "cookies",
		title: "Cookies and local storage",
		body: (
			<>
				<p>
					We use only the cookies and browser storage needed to run the Service:
				</p>
				<ul>
					<li>session and security (XSRF) cookies;</li>
					<li>your log in token, saved in your browser's local storage;</li>
					<li>
						your theme (appearance) and sidebar preferences, and which Kitchen you
						last selected;
					</li>
					<li>
						the details from your last order (name, phone, email and house
						number), saved only in your browser so you do not have to type them
						again;
					</li>
					<li>whether you turned push notifications off on this device; and</li>
					<li>
						a referral code, kept in local storage and briefly in a cookie during
						Google sign-in, that remembers who invited you.
					</li>
				</ul>
				<p>
					We do not use advertising or third-party tracking cookies. You can clear
					cookies and site data in your browser at any time, which will remove
					your saved details and log you out.
				</p>
			</>
		),
	},
	{
		id: "children",
		title: "Children",
		body: (
			<p>
				Kitchen accounts are only for people aged 18 and over. Children should only
				order with the permission of a parent or guardian. If you believe a child
				has given us personal data without that permission, contact us and we will
				delete it.
			</p>
		),
	},
	{
		id: "changes",
		title: "Changes to this policy",
		body: (
			<p>
				We may update this policy from time to time. We will post the new version
				here and update the date above. For material changes we will also notify
				account holders in the app or by email.
			</p>
		),
	},
]

export default function Privacy() {
	return (
		<LegalDocument
			title="Privacy Policy"
			intro={
				<p>
					This policy explains what personal data {LEGAL.appName} collects when you
					order from a Kitchen or run one, why, who we share it with and the rights
					you have over it.
				</p>
			}
			sections={sections}
		/>
	)
}
