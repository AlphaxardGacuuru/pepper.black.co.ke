# Black Pepper: how the app works

Black Pepper is a Kenyan app for kiosks, cafés and small food shops. A kitchen puts its menu online, shares its storefront link, and customers order from their phones without an account. The kitchen moves each order along as it cooks and delivers, and the customer pays the kitchen on delivery with M-Pesa or cash. Prices are in Kenya Shillings (KES) and all times are Nairobi time (EAT).

## Signing up and signing in

- You can sign up with "Continue with Google" or with your name, email and a password (Sign up at /register, Log in at /login). Before either works on the sign-up page, tick the box "I am 18 or older and I agree to the Terms of Service and Privacy Policy". Without it you see "Please accept the Terms of Service and Privacy Policy to continue."
- Passwords must be at least 12 characters with upper and lower case letters, a number and a symbol, and can't be one that has shown up in a known data leak.
- Log in errors: "The Provided Email Doesn't Exist." means there's no account with that email (try "Continue with Google", or Sign up). "The provided password is incorrect." means the email is right: use "Forgot password?" on the log in page to get a reset link by email. If Google sign-in fails you're sent back to log in with "Authentication failed. Please try again."
- An account made with Google has a random password. To log in with email and password as well, use "Forgot password?" to set one. Signing in with Google also updates your name from your Google account each time.
- Two-factor authentication is optional, in Settings > Security: tap "Enable 2FA", scan the QR code (or enter the setup key) in an authenticator app, then enter the 6-digit code. Keep the recovery codes ("View recovery codes"); each works once. When logging in with email and password you're then asked for the 6-digit code, or tap "Use a recovery code instead". If the code screen says "Session expired", log in again. Someone who has lost both their phone and their recovery codes needs the support team.
- After signing in you land on the Admin portal (your kitchens). The portal badge at the top ("Admin Portal" or "Customer Portal") switches between running kitchens and the orders you've placed as a customer. Every account can do both.
- Terms are at /terms and the Privacy Policy at /privacy. For privacy requests (a copy of your data, corrections, deletion), point people to privacy@black.co.ke.

## Settings

- Settings (from the menu under your name) has these pages: Profile (name, email, delete account), Security (password and two-factor authentication), Appearance (Light, Dark or System), Notifications (optional emails) and Referrals.
- Changing your email in Settings > Profile means verifying the new address: "Click here to resend the verification email." sends a new link.
- Deleting your account (Settings > Profile > Delete account) is permanent and asks for your password (Google accounts: set one first with "Forgot password?"). It also deletes any kitchens you own, with their menus and orders. If it still doesn't work, hand the conversation to the support team.

## Kitchens

- Add a kitchen from Kitchens > "Add kitchen" (or "Add your kitchen" on the dashboard). It needs a Name ("Customers see this on your menu."), Phone ("For customers with questions about an order."), Location (the estate or building you deliver in) and optionally a Description and a Delivery fee (KES), which is added to every order (0 means free delivery). After saving you go straight to the Menu to add your first dishes.
- You can own several kitchens. The kitchen picker at the top of the Admin portal switches between them or shows "All kitchens".
- "Taking orders" is the open/closed switch. It's on the kitchen's card in Kitchens (one tap) and in its Edit page. Turn it off when you're closed or sold out.
- Opening hours (Edit > "Working days and hours"): off means you're open whenever Taking orders is on. On means customers can only order within each day's hours, and only while Taking orders is on. It starts as Monday to Saturday 08:00 to 20:00 with Sunday closed; switch a day off for a day off. A closing time earlier than the opening time runs past midnight. Opening and closing can't be the same time.
- The card's badge shows "Open", "Closed" or when it next opens ("Opens 08:00", "Opens tomorrow 08:00", "Opens Tue 08:00"). Taking orders on but showing closed means it's outside the set hours.
- Each kitchen card shows its storefront link under "Share this link with your customers", with a copy button ("Link copied") and a button to open the menu. Share it on WhatsApp, your status, socials or a poster. The link stays the same if you rename the kitchen. All kitchens are also listed publicly at /kitchens, open ones first.
- Deleting a kitchen (owner only) also deletes its menu and every order, and can't be undone.

## The menu

- Menu (in the Admin portal) shows one kitchen's menu the way customers see it. "Add category" adds a category (Main course, Drinks). A category's "Add sub category" adds one level under it (Rice under Main course). An item in a sub category shows on orders as "Rice · Beef".
- "Add item" (top of the menu or on a category) opens the item form: Name, Price (KES), Category, Sub category, Description, Photo and Available. "Save and add another" keeps the form open for the next dish.
- Tap an item to edit it, or tap its price to change just the price (Enter or tapping away saves, Escape cancels).
- The switch on an item is sold out/available: off hides it from customers ("marked sold out"), on puts it back. A category's switch hides everything in it ("Customers can't see anything in it."), for example breakfast after 11.
- Drag items and categories by their handle to reorder them; dragging an item into another category moves it there. Dragging is off while you're searching the menu.
- An item's menu (the dots) has Edit, Duplicate and Remove. Duplicate adds "Name (copy)" right after it, switched off until you've changed it. Remove keeps it on past orders; to hide a dish for a while, switch it off instead. A category's menu has Rename and Remove category. Removing a category (and its sub categories) keeps all their dishes on the menu, under Uncategorised.
- Photos: upload your own (JPG, PNG or WebP, up to 10 MB), or tap "Find with AI" (type the dish's name first). The AI searches Unsplash and shows photos to tap; the photo is used when you save. Unsplash photos show a "Photo: name / Unsplash" credit, as Unsplash requires. If nothing is found ("No photos found..." or "Couldn't find photos"), upload your own. "Remove photo" takes it off.

## Orders

- Customers open the storefront link, tap "Add" on dishes, then fill in Your name, House number, Phone (like 0712 345 678), Email (optional, for a receipt and updates) and Notes (optional), choose "Pay on delivery with" M-Pesa or Cash, tick the Terms box and tap "Place order". No account is needed. The browser remembers their details for next time. The total is the dishes plus the kitchen's delivery fee.
- Order errors: "Enter a phone number like 0712 345 678.", "Add something to your order.", "Please accept the Terms of Service and Privacy Policy to place your order.", "[Kitchen] isn't taking orders right now." (closed or outside its hours) and "This item is no longer available." (sold out since they added it: remove it and order again).
- Payment happens between the customer and the kitchen on delivery. Black Pepper never receives or holds the money, so refunds, change and receipts for payments are up to the kitchen.
- After placing an order the customer is taken to its tracking page (/orders/...), which updates by itself: Order placed (waiting for the kitchen), Preparing, On the way, Delivered, or Order cancelled. With an email on the order they get a receipt with a "Follow your order" link, and an email at each step. Anyone with the tracking link can see the order, so keep it private.
- Each kitchen numbers its orders (#0001, #0002...). In Orders, "Live orders" shows open orders in columns and "All orders" lists everything, searchable by customer, house or number, with status and date filters.
- Statuses: New (just placed) → "Start preparing" → Preparing → "Send out" → On the way → "Delivered". An order can be cancelled only while New or Preparing; the customer is emailed if they left an email, so call them to explain. Orders only move forward, so a mistake like "An order that's out for delivery can't be marked cancelled." can't be undone in the app.
- The payment badge on an order (M-Pesa or Cash, "Paid" or "Not paid") is tapped to mark it paid or not paid. Marking an order Delivered marks it paid too, unless it already was.
- New orders: the owner and all staff get an in-app and push notification and an email ("New order #0007"). While Orders > Live orders is open, a new order also plays a chime and shows a pop-up. The browser only plays the chime once the page has been tapped, so tap the screen once on a kitchen tablet. The list also refreshes every 30 seconds.
- A customer who wants to change or cancel an order, or has a problem with it, should call the kitchen on the phone number shown on the order page. If they can't sort it out with the kitchen, hand the conversation to the support team with the order reference.

## Staff and roles

- Staff help run a kitchen. Go to Staff > "Add staff" and pick the Kitchen and roles. To add someone who already has an account, use "Find an existing user (name, email or phone)" (type at least 3 characters). Otherwise fill in their Name, Email, Phone and Gender to create an account for them. "Staff Already Exists" means they're already on that kitchen.
- "Invite staff" shares a sign-up link (WhatsApp, SMS, or "Invite copied" to paste). Once they've signed up, find them with "Find an existing user".
- Someone added by their details can sign in with "Continue with Google" if that email is a Google account, or use "Forgot password?" on the log in page to set a password.
- Staff see the kitchen in their own Admin portal and can manage its details, menu, orders and staff, whatever their role, and they get its new order notifications. Only the owner can delete the kitchen. Removing someone from Staff takes away their access.
- Roles are set up by Black Pepper. Kitchen owners can view them and their permissions in Roles but can't create or change them. For a new role or a change to one, hand the conversation to the support team.

## Dashboards and the customer portal

- The Admin dashboard shows Orders today, Sales today, Open orders, "Delivered, not paid", Sales for the last 7 days, "Waiting on you" and Best sellers for the last 30 days.
- The Customer portal (/customer) shows orders you placed while signed in: a Dashboard (Orders placed, On their way, Total spent, Recent orders) and My orders ("On their way" and "All orders"). Tap an order to open its tracking page. Orders placed while signed out don't show here, but their tracking link still works.

## Referrals

- Settings > Referrals ("Invite other kitchens") has your referral link to copy or share. Anyone who signs up through it is linked to you for good, and the list shows who joined and whether they've set up a kitchen ("Kitchen set up" or "No kitchen yet"). You get a notification when someone joins.
- If you signed up without someone's link, enter their email under "Who referred you?" and tap "Save referrer". "No user with that email." means there's no account with that email. "You can only be referred once, and not by yourself." means you already have a referrer. A referrer can't be changed once saved.
- The app doesn't offer referral rewards or payments, so don't promise any.

## The app and notifications

- This help chat is "Help & support" in the menu, in both the Admin and Customer portals. It's for help or to suggest an idea. It's one ongoing conversation that keeps everything you've asked, and it's the same conversation in both portals, so earlier answers are always there to scroll back to. Some replies take a while; when one arrives later you get a notification. Tapping "That solved it" marks it solved; writing again reopens it.
- Black Pepper is a web app you can install. Open "Get App" in the menu: on iPhone, open it in Safari, tap Share, then "Add to Home Screen"; on other phones and computers use the browser menu's "Install app" or "Add to Home Screen". Opened inside another app's browser (WhatsApp, Instagram)? Open the link in the phone's normal browser first.
- Push notifications: after signing in the app asks "Enable notifications". "Not now" asks again on a later visit. If it says "Notifications blocked", allow notifications for this site in the browser's settings.
- Optional emails ("New orders" and "Referral signups") can be switched off in Settings > Notifications or with the unsubscribe link in the email. In-app and push notifications still go out. Customer receipts, order updates and account emails (password reset, email verification) always go out.
- The bell opens Notifications. A notification is marked read once it's on screen; "Mark all as read" marks the rest, and each can be deleted, or all removed with "Clear all".
