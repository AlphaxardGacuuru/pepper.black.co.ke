<?php

namespace Database\Seeders;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Store;
use App\Models\User;
use App\Models\UserStore;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Black Pot, the store shown to clients: a Kenyan kitchen in Tsavo Rising
 * with its staff and a full menu by category. Seeded in production too,
 * owned by Alphaxard, and skipped once it exists.
 */
class BlackPotSeeder extends Seeder
{
    protected const OWNER_EMAIL = "alphaxardgacuuru47@gmail.com";

    protected const SLUG = "black-pot";

    protected const HOURS = ["open" => "07:00", "close" => "22:00"];

    /**
     * How many of each search's photos have been handed out.
     *
     * @var array<string, int>
     */
    protected array $photosUsed = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    protected const STAFF = [
        ["name" => "Esther Nduta", "gender" => "female", "phone" => "0700000201", "avatar" => "avatar-women", "roles" => ["Store Manager", "Menu Manager"]],
        ["name" => "Joseph Kamau", "gender" => "male", "phone" => "0700000202", "avatar" => "avatar-men", "roles" => ["Cook", "Menu Manager"]],
        ["name" => "Lucy Wairimu", "gender" => "female", "phone" => "0700000203", "avatar" => "avatar-women", "roles" => ["Cook"]],
        ["name" => "Peter Mutiso", "gender" => "male", "phone" => "0700000204", "avatar" => "avatar-men", "roles" => ["Cook"]],
        ["name" => "Grace Akinyi", "gender" => "female", "phone" => "0700000205", "avatar" => "avatar-women", "roles" => ["Orders Manager"]],
        ["name" => "Samuel Kibet", "gender" => "male", "phone" => "0700000206", "avatar" => "avatar-men", "roles" => ["Delivery"]],
        ["name" => "Dennis Omondi", "gender" => "male", "phone" => "0700000207", "avatar" => "avatar-men", "roles" => ["Delivery"]],
    ];

    /**
     * Category => subcategory ("" for none) => items, each with its price
     * in KES and photo. An item in a subcategory is ordered as
     * "Subcategory · Item", so its name reads well after it.
     *
     * @var array<string, array<string, array<int, array<string, mixed>>>>
     */
    protected const MENU = [
        "Breakfast" => [
            "Hot Drinks" => [
                ["name" => "Kenyan Tea", "price" => 80, "photo" => "tea",
                    "description" => "Strong Kericho tea brewed with milk, served sweet or plain."],
                ["name" => "Masala Chai", "price" => 120, "photo" => "chai",
                    "description" => "Kenyan tea simmered with ginger, cardamom, cinnamon and cloves."],
                ["name" => "Black Coffee", "price" => 150, "photo" => "coffee",
                    "description" => "Freshly brewed Kiambu AA coffee."],
                ["name" => "Dawa", "price" => 200, "photo" => "ginger",
                    "description" => "Hot ginger, lemon and honey: the cure for a cold morning."],
            ],
            "Bites" => [
                ["name" => "Mandazi (2 pcs)", "price" => 50, "photo" => "mandazi",
                    "description" => "Soft, lightly sweet coconut and cardamom doughnuts, fried fresh every morning."],
                ["name" => "Beef Samosa", "price" => 70, "photo" => "samosa",
                    "description" => "Crisp pastry filled with spiced minced beef, onion and dhania."],
                ["name" => "Spanish Omelette", "price" => 300, "photo" => "omelette",
                    "description" => "Three eggs with potato, onion, tomato and green pepper, with toast."],
                ["name" => "Full Kenyan Breakfast", "price" => 550, "photo" => "breakfast",
                    "description" => "Two eggs your way, beef sausage, baked beans, toast and a cup of tea."],
            ],
        ],
        "Mains" => [
            "Nyama Choma" => [
                ["name" => "Goat (½ kg)", "price" => 900, "photo" => "goat",
                    "description" => "Slow-roasted goat on the charcoal grill, with kachumbari and your choice of ugali or fries."],
                ["name" => "Beef (½ kg)", "price" => 850, "photo" => "beefchoma",
                    "description" => "Tender charcoal-grilled beef with kachumbari and ugali or fries."],
                ["name" => "Platter for Two", "price" => 2200, "photo" => "platter",
                    "description" => "1 kg of mixed goat and beef choma with mutura, fries, ugali and kachumbari. Feeds two hungry people."],
            ],
            "Stews" => [
                ["name" => "Beef", "price" => 450, "photo" => "beefstew",
                    "description" => "Beef slow-cooked with tomatoes, onions and dhania. Served with ugali, rice or chapati."],
                ["name" => "Kienyeji Chicken", "price" => 750, "photo" => "chickenstew",
                    "description" => "Free-range chicken stewed for hours until rich and tender. Served with ugali, rice or chapati."],
                ["name" => "Matumbo Fry", "price" => 400, "photo" => "tripe",
                    "description" => "Well-cleaned tripe fried with onions, tomatoes and green chilli."],
            ],
            "Fish" => [
                ["name" => "Whole Tilapia", "price" => 900, "photo" => "tilapia",
                    "description" => "Lake Victoria tilapia, deep-fried whole, with ugali and sukuma wiki."],
                ["name" => "Tilapia Fillet in Coconut Sauce", "price" => 750, "photo" => "fishfillet",
                    "description" => "Pan-fried fillet in a mild coconut and tomato sauce, with rice or chapati."],
            ],
            "Vegetarian" => [
                ["name" => "Githeri", "price" => 300, "photo" => "githeri",
                    "description" => "Maize and beans fried with onions, carrots and potatoes."],
                ["name" => "Ndengu", "price" => 300, "photo" => "ndengu",
                    "description" => "Green grams in a light coconut curry, best with chapati."],
                ["name" => "Bean Stew", "price" => 250, "photo" => "beans",
                    "description" => "Rosecoco beans stewed with tomatoes and onions."],
            ],
        ],
        "Swahili Coast" => [
            "" => [
                ["name" => "Beef Pilau", "price" => 450, "photo" => "pilau",
                    "description" => "Rice cooked with beef and whole pilau spices, served with kachumbari."],
                ["name" => "Chicken Biryani", "price" => 650, "photo" => "biryani",
                    "description" => "Mombasa-style biryani: spiced chicken layered with saffron rice and crispy onions."],
                ["name" => "Swahili Fish Curry", "price" => 850, "photo" => "fishcurry",
                    "description" => "Kingfish in a coconut, tamarind and turmeric sauce, with rice or chapati."],
            ],
        ],
        "Street Food" => [
            "" => [
                ["name" => "Mshikaki", "price" => 300, "photo" => "skewers",
                    "description" => "Three marinated beef skewers off the grill, with kachumbari."],
                ["name" => "Mutura", "price" => 250, "photo" => "mutura",
                    "description" => "Kenyan grilled sausage, sliced and served with kachumbari and chilli."],
                ["name" => "Smokie Pasua", "price" => 100, "photo" => "smokie",
                    "description" => "A beef smokie split and stuffed with kachumbari."],
                ["name" => "Chips Masala", "price" => 350, "photo" => "masala",
                    "description" => "Fries tossed in a spicy tomato masala sauce."],
                ["name" => "Roast Maize", "price" => 80, "photo" => "maize",
                    "description" => "Charcoal-roasted maize rubbed with lime, chilli and salt."],
            ],
        ],
        "Sides" => [
            "" => [
                ["name" => "Ugali", "price" => 100, "photo" => "ugali",
                    "description" => "Firm white maize meal ugali."],
                ["name" => "Chapati", "price" => 40, "photo" => "chapati",
                    "description" => "Soft, layered chapati, made to order."],
                ["name" => "Steamed Rice", "price" => 150, "photo" => "rice",
                    "description" => "Fluffy Pishori rice."],
                ["name" => "Sukuma Wiki", "price" => 100, "photo" => "greens",
                    "description" => "Collard greens fried with onions and tomatoes."],
                ["name" => "Kachumbari", "price" => 100, "photo" => "kachumbari",
                    "description" => "Fresh tomato, onion, chilli and dhania salad."],
                ["name" => "Mukimo", "price" => 200, "photo" => "mukimo",
                    "description" => "Mashed potatoes with pumpkin leaves, maize and peas."],
                ["name" => "Fries", "price" => 200, "photo" => "fries",
                    "description" => "Golden, crispy fries with tomato sauce."],
            ],
        ],
        "Drinks" => [
            "Fresh Juices" => [
                ["name" => "Passion", "price" => 200, "photo" => "passion",
                    "description" => "Freshly blended passion fruit juice."],
                ["name" => "Mango", "price" => 250, "photo" => "mango",
                    "description" => "Thick juice from ripe Kent mangoes."],
                ["name" => "Tamarind (Ukwaju)", "price" => 200, "photo" => "tamarind",
                    "description" => "Sweet and tangy tamarind juice, a coastal favourite."],
            ],
            "Smoothies" => [
                ["name" => "Avocado", "price" => 350, "photo" => "avocado",
                    "description" => "Creamy avocado blended with milk and honey."],
                ["name" => "Banana & Peanut", "price" => 350, "photo" => "banana",
                    "description" => "Banana, peanut butter, milk and a pinch of cinnamon."],
            ],
            "Soft Drinks" => [
                ["name" => "Soda (500 ml)", "price" => 100, "photo" => "soda",
                    "description" => "Coca-Cola, Fanta, Sprite or Stoney, ice cold."],
                ["name" => "Water (500 ml)", "price" => 80, "photo" => "water",
                    "description" => "Still mineral water."],
            ],
        ],
        "Desserts" => [
            "" => [
                ["name" => "Fruit Salad", "price" => 250, "photo" => "fruitsalad",
                    "description" => "Pineapple, mango, pawpaw, watermelon and banana with passion fruit."],
                ["name" => "Kaimati (6 pcs)", "price" => 150, "photo" => "kaimati",
                    "description" => "Crunchy Swahili dumplings soaked in cardamom syrup."],
            ],
        ],
    ];

    public function run(): void
    {
        if (Store::query()
            ->where("slug", self::SLUG)
            ->exists()) {
            return;
        }

        $owner = User::query()
            ->where("email", self::OWNER_EMAIL)
            ->firstOrFail();

        $store = Store::query()
            ->forceCreate([
                "user_id" => $owner->id,
                "name" => "Black Pot",
                "slug" => self::SLUG,
                "location" => "Tsavo Rising",
                "phone" => "0700364446",
                "description" => "Home-style Kenyan food from the charcoal grill and the pot: nyama choma, stews, Swahili dishes and fresh juices. Order for delivery or pick up.",
                "delivery_fee" => 150,
                "offers_delivery" => true,
                "offers_pickup" => true,
                "is_open" => true,
                "opening_hours" => collect(["mon", "tue", "wed", "thu", "fri", "sat", "sun"])
                    ->mapWithKeys(fn (string $day) => [$day => self::HOURS])
                    ->all(),
            ]);

        $this->staff($store);

        collect(self::MENU)
            ->keys()
            ->each(fn (string $category, int $position) => $this->category($store, $category, $position));
    }

    /**
     * Each staff member's account and place at the store. Each gender's
     * avatars are handed out in turn.
     */
    protected function staff(Store $store): void
    {
        $avatars = collect(self::STAFF)
            ->pluck("avatar")
            ->unique()
            ->mapWithKeys(fn (string $key) => [$key => collect(self::PHOTOS[$key])]);

        collect(self::STAFF)
            ->each(function (array $member) use ($store, $avatars) {
                $user = User::query()
                    ->forceCreate([
                        "name" => $member["name"],
                        "email" => Str::of($member["name"])
                            ->lower()
                            ->replace(" ", ".")
                            ->append("@pepper.black.co.ke")
                            ->toString(),
                        "email_verified_at" => now(),
                        "phone" => $member["phone"],
                        "gender" => $member["gender"],
                        "avatar" => $avatars[$member["avatar"]]
                            ->shift()["url"],
                        // Shown to clients, so nobody signs in as them.
                        "password" => Hash::make(Str::random(40)),
                        "terms_accepted_at" => now(),
                    ]);

                UserStore::query()
                    ->forceCreate([
                        "user_id" => $user->id,
                        "store_id" => $store->id,
                        "type" => "staff",
                    ])
                    ->syncRoles($member["roles"]);
            });
    }

    /**
     * A category with its subcategories and items.
     */
    protected function category(Store $store, string $name, int $position): void
    {
        $category = MenuCategory::query()
            ->forceCreate([
                "store_id" => $store->id,
                "name" => $name,
                "position" => $position,
            ]);

        collect(self::MENU[$name])
            ->keys()
            ->each(fn (string $subcategory, int $subPosition) => collect(self::MENU[$name][$subcategory])
                ->each(fn (array $item, int $itemPosition) => MenuItem::query()
                    ->forceCreate([
                        "store_id" => $store->id,
                        "menu_category_id" => $subcategory === ""
                            ? $category->id
                            : MenuCategory::query()
                                ->firstOrCreate([
                                    "store_id" => $store->id,
                                    "parent_id" => $category->id,
                                    "name" => $subcategory,
                                ], ["position" => $subPosition])
                                ->id,
                        "name" => $item["name"],
                        "description" => $item["description"],
                        ...$this->photo($item["photo"]),
                        "price" => $item["price"],
                        "position" => $itemPosition,
                    ])));
    }

    /**
     * The next of a search's picked photos, as the image and its credit,
     * cycling when more items share a search than it has photos.
     *
     * @return array{image: string, image_credit: array{name: string, url: string}}
     */
    protected function photo(string $key): array
    {
        $index = $this->photosUsed[$key] = ($this->photosUsed[$key] ?? -1) + 1;
        $photo = self::PHOTOS[$key][$index % count(self::PHOTOS[$key])];

        return ["image" => $photo["url"], "image_credit" => $photo["credit"]];
    }

    /**
     * Unsplash photos (their API terms: hotlinked and credited), picked by
     * hand for each item.
     *
     * @var array<string, array<int, array{url: string, credit: array{name: string, url: string}}>>
     */
    protected const PHOTOS = [
        "avatar-women" => [
            ["url" => "https://images.unsplash.com/photo-1653899665441-e52920ff25e9?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8YWZyaWNhbiUyMHdvbWFuJTIwcG9ydHJhaXQlMjBzbWlsaW5nJTIwcHJvZmVzc2lvbmFsfGVufDF8Mnx8fDE3OTg0MDUyNDd8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Okechukwu Francis", "url" => "https://unsplash.com/@obenpixels?utm_source=black_pepper&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1559563526-cff7656d1ae6?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MTh8fGJsYWNrJTIwd29tYW4lMjBoZWFkc2hvdHxlbnwxfDJ8fHwxNzk4NDA4OTcyfDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Terricks Noah", "url" => "https://unsplash.com/@major001?utm_source=black_pepper&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1551441440-cea5f72f05a5?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8OXx8YmxhY2slMjB3b21hbiUyMGhlYWRzaG90fGVufDF8Mnx8fDE3OTg0MDg5NzJ8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "quin tash", "url" => "https://unsplash.com/@quintash?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "avatar-men" => [
            ["url" => "https://images.unsplash.com/photo-1520451644838-906a72aa7c86?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8YWZyaWNhbiUyMG1hbiUyMHBvcnRyYWl0JTIwc21pbGluZyUyMHByb2Zlc3Npb25hbHxlbnwxfDJ8fHwxNzk4NDA1MjQ4fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Mika Ruusunen", "url" => "https://unsplash.com/@mikafinland?utm_source=black_pepper&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1678282955808-de92256dbd59?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NXx8YWZyaWNhbiUyMG1hbiUyMHBvcnRyYWl0JTIwc21pbGluZyUyMHByb2Zlc3Npb25hbHxlbnwxfDJ8fHwxNzk4NDA1MjQ4fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Oluwatobi", "url" => "https://unsplash.com/@oluwatobisimii?utm_source=black_pepper&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1683135027247-c407c9e4bfbb?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MTB8fGFmcmljYW4lMjBtYW4lMjBwb3J0cmFpdCUyMHNtaWxpbmclMjBwcm9mZXNzaW9uYWx8ZW58MXwyfHx8MTc5ODQwNTI0OHww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Micheal Ogungbe", "url" => "https://unsplash.com/@micheal632?utm_source=black_pepper&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1726160182266-f5ff7f78682d?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8OXx8YWZyaWNhbiUyMG1hbiUyMHBvcnRyYWl0JTIwc21pbGluZyUyMHByb2Zlc3Npb25hbHxlbnwxfDJ8fHwxNzk4NDA1MjQ4fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Hamidu Samuel Mansaray", "url" => "https://unsplash.com/@samueloxm?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "tea" => [
            ["url" => "https://images.unsplash.com/photo-1634299406775-90f32b656536?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8a2VueWFuJTIwY2hhaSUyMHRlYSUyMG1pbGt8ZW58MXwwfHx8MTc5ODQwNTI2NXww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "VD Photography", "url" => "https://unsplash.com/@vdphotography?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "chai" => [
            ["url" => "https://images.unsplash.com/photo-1648192312898-838f9b322f47?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Nnx8a2VueWFuJTIwY2hhaSUyMHRlYSUyMG1pbGt8ZW58MXwwfHx8MTc5ODQwNTI2NXww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Kamal Preet Kaur", "url" => "https://unsplash.com/@kamalpreetkaur?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "coffee" => [
            ["url" => "https://images.unsplash.com/photo-1634913564795-7825a3266590?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8YmxhY2slMjBjb2ZmZWUlMjBjdXB8ZW58MXwwfHx8MTc5ODQwNTI2Nnww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Debashis RC Biswas", "url" => "https://unsplash.com/@rcsalbum?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "ginger" => [
            ["url" => "https://images.unsplash.com/photo-1682530016867-6fcc63df0cfb?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NHx8Z2luZ2VyJTIwbGVtb24lMjBob25leSUyMHRlYXxlbnwxfDB8fHwxNzk4NDA1MjY3fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Kelly Sikkema", "url" => "https://unsplash.com/@kellysikkema?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "mandazi" => [
            ["url" => "https://images.unsplash.com/photo-1665833613236-7c1d087463b1?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8YWZyaWNhbiUyMGRvdWdobnV0c3xlbnwxfHx8fDE3OTg0MDg5ODF8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Keesha's Kitchen", "url" => "https://unsplash.com/@keeshasskitchen?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "samosa" => [
            ["url" => "https://images.unsplash.com/photo-1601050690597-df0568f70950?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8c2Ftb3NhfGVufDF8MHx8fDE3OTg0MDUyNjh8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "kabir cheema", "url" => "https://unsplash.com/@kabircheema?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "omelette" => [
            ["url" => "https://images.unsplash.com/photo-1639669794539-952631b44515?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8c3BhbmlzaCUyMG9tZWxldHRlfGVufDF8MHx8fDE3OTg0MDUyNjl8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "blackieshoot", "url" => "https://unsplash.com/@blackieshoot?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "breakfast" => [
            ["url" => "https://images.unsplash.com/photo-1655979283362-535e6a167a53?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8ZnVsbCUyMGJyZWFrZmFzdCUyMGVnZ3MlMjBzYXVzYWdlJTIwYmVhbnN8ZW58MXwwfHx8MTc5ODQwNTI2OHww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Ajeet Panesar", "url" => "https://unsplash.com/@ajeetpanesarphotography?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "goat" => [
            ["url" => "https://images.unsplash.com/photo-1793881012840-e85d16d03f64?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8bnlhbWElMjBjaG9tYSUyMGdyaWxsZWQlMjBtZWF0fGVufDF8MHx8fDE3OTg0MDUyNzB8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Abenteuer Albanien", "url" => "https://unsplash.com/@abenteueralbanien?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "beefchoma" => [
            ["url" => "https://images.unsplash.com/photo-1586058584816-869476c63ff7?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NXx8bnlhbWElMjBjaG9tYSUyMGdyaWxsZWQlMjBtZWF0fGVufDF8MHx8fDE3OTg0MDUyNzB8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Chantal Lim", "url" => "https://unsplash.com/@chantallim?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "platter" => [
            ["url" => "https://images.unsplash.com/photo-1702827482755-cb3c3fdef0c7?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NHx8bnlhbWElMjBjaG9tYSUyMGdyaWxsZWQlMjBtZWF0fGVufDF8MHx8fDE3OTg0MDUyNzB8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Alfredo Burgos", "url" => "https://unsplash.com/@aburgosphoto?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "beefstew" => [
            ["url" => "https://images.unsplash.com/photo-1664741662725-bd131742b7b7?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8YmVlZiUyMHN0ZXd8ZW58MXwwfHx8MTc5ODQwNTI3MXww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Laura Ohlman", "url" => "https://unsplash.com/@ohlmanphotography?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "chickenstew" => [
            ["url" => "https://images.unsplash.com/photo-1665332398215-825114bbb355?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8M3x8Y2hpY2tlbiUyMHN0ZXclMjBhZnJpY2FufGVufDF8MHx8fDE3OTg0MDUyNzJ8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Keesha's Kitchen", "url" => "https://unsplash.com/@keeshasskitchen?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "tripe" => [
            ["url" => "https://images.unsplash.com/photo-1787465195117-231e63fe1b47?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8dHJpcGUlMjBzdGV3fGVufDF8MHx8fDE3OTg0MDUyNzN8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Saeed Isavy", "url" => "https://unsplash.com/@saeedisavy1?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "tilapia" => [
            ["url" => "https://images.unsplash.com/photo-1665401015549-712c0dc5ef85?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8ZnJpZWQlMjB3aG9sZSUyMHRpbGFwaWElMjBmaXNofGVufDF8MHx8fDE3OTg0MDUyNzN8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Keesha's Kitchen", "url" => "https://unsplash.com/@keeshasskitchen?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "fishfillet" => [
            ["url" => "https://images.unsplash.com/photo-1645066804237-08145dd196e9?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NHx8Y29jb251dCUyMGZpc2glMjBjdXJyeXxlbnwxfDB8fHwxNzk4NDA1Mjc0fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "satria setiawan", "url" => "https://unsplash.com/@satriaesetiawan?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "githeri" => [
            ["url" => "https://images.unsplash.com/photo-1575919094625-6c0fcda78000?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8YmVhbnMlMjBhbmQlMjBtYWl6ZSUyMHN0ZXd8ZW58MXwwfHx8MTc5ODQwNTI3NXww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "jaikishan patel", "url" => "https://unsplash.com/@magictype?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "ndengu" => [
            ["url" => "https://images.unsplash.com/photo-1576846806147-8065a16f89b0?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8bGVudGlsJTIwc3RldyUyMGNoYXBhdGl8ZW58MXwwfHx8MTc5ODQwNTI3NXww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Viraj Sawant", "url" => "https://unsplash.com/@virajsawant?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "beans" => [
            ["url" => "https://images.unsplash.com/photo-1591386767153-987783380885?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8YmVhbnMlMjBhbmQlMjBtYWl6ZSUyMHN0ZXd8ZW58MXwwfHx8MTc5ODQwNTI3NXww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Artur Kornakov", "url" => "https://unsplash.com/@arturkornakov?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "pilau" => [
            ["url" => "https://images.unsplash.com/photo-1603133872878-684f208fb84b?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NHx8cGlsYXUlMjByaWNlfGVufDF8MHx8fDE3OTg0MDUyNzZ8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Christopher Alvarenga", "url" => "https://unsplash.com/@krizphoto?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "biryani" => [
            ["url" => "https://images.unsplash.com/photo-1631515243349-e0cb75fb8d3a?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8Y2hpY2tlbiUyMGJpcnlhbml8ZW58MXwwfHx8MTc5ODQwNTI3N3ww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Mario Raj", "url" => "https://unsplash.com/@chefmariii?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "fishcurry" => [
            ["url" => "https://images.unsplash.com/photo-1626508035297-0cd27c397d67?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8Y29jb251dCUyMGZpc2glMjBjdXJyeXxlbnwxfDB8fHwxNzk4NDA1Mjc0fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Lampos Aritonang", "url" => "https://unsplash.com/@lamposaritonang?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "skewers" => [
            ["url" => "https://images.unsplash.com/photo-1779474989201-fe2d22ff3f79?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NXx8YmVlZiUyMHNrZXdlcnMlMjBncmlsbHxlbnwxfDB8fHwxNzk4NDA1Mjc3fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Muha Ajjan", "url" => "https://unsplash.com/@isword?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "mutura" => [
            ["url" => "https://images.unsplash.com/photo-1789372666317-4e8d0cbc1bb1?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Nnx8Z3JpbGxlZCUyMHNhdXNhZ2UlMjBzdHJlZXQlMjBmb29kfGVufDF8MHx8fDE3OTg0MDUyNzh8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Haydn", "url" => "https://unsplash.com/@hgpound?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "smokie" => [
            ["url" => "https://images.unsplash.com/photo-1776260486226-11dabfacf5f2?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8OHx8Z3JpbGxlZCUyMHNhdXNhZ2UlMjBzdHJlZXQlMjBmb29kfGVufDF8MHx8fDE3OTg0MDUyNzh8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "engin akyurt", "url" => "https://unsplash.com/@enginakyurt?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "masala" => [
            ["url" => "https://images.unsplash.com/photo-1541592106381-b31e9677c0e5?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NHx8ZnJlbmNoJTIwZnJpZXN8ZW58MXwwfHx8MTc5ODQwNTI3OXww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Louis Hansel", "url" => "https://unsplash.com/@louishansel?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "maize" => [
            ["url" => "https://images.unsplash.com/photo-1598178986971-68fc5210483f?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8M3x8cm9hc3RlZCUyMGNvcm4lMjBvbiUyMHRoZSUyMGNvYnxlbnwxfDB8fHwxNzk4NDA1MjgwfDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Syed Ali", "url" => "https://unsplash.com/@syedmohdali121?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "ugali" => [
            ["url" => "https://images.unsplash.com/photo-1736239092568-21614c4b783f?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NHx8dWdhbGklMjBhZnJpY2FuJTIwZm9vZHxlbnwxfDB8fHwxNzk4NDA4OTQxfDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Anil Sharma", "url" => "https://unsplash.com/@anil_sharma_india?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "chapati" => [
            ["url" => "https://images.unsplash.com/photo-1599232288126-7dbd2127db14?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8Y2hhcGF0aSUyMGZsYXRicmVhZHxlbnwxfDB8fHwxNzk4NDA4OTQxfDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Sergio Contreras", "url" => "https://unsplash.com/@contarcos?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "rice" => [
            ["url" => "https://images.unsplash.com/photo-1536304993881-ff6e9eefa2a6?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8c3RlYW1lZCUyMHdoaXRlJTIwcmljZSUyMGJvd2x8ZW58MXwwfHx8MTc5ODQwODk0NHww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Pille R. Priske", "url" => "https://unsplash.com/@pillepriske?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "greens" => [
            ["url" => "https://images.unsplash.com/photo-1662041648634-684d7d09ebbf?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8c2F1dGVlZCUyMGNvbGxhcmQlMjBncmVlbnN8ZW58MXwwfHx8MTc5ODQwODk0Mnww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Stephen McFadden", "url" => "https://unsplash.com/@videoguy80?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "kachumbari" => [
            ["url" => "https://images.unsplash.com/photo-1665332962395-055bc5e562bc?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8dG9tYXRvJTIwb25pb24lMjBzYWxhZHxlbnwxfDB8fHwxNzk4NDA4OTQyfDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Keesha's Kitchen", "url" => "https://unsplash.com/@keeshasskitchen?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "mukimo" => [
            ["url" => "https://images.unsplash.com/photo-1724041305788-afe63ae3bb5a?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NHx8bWFzaGVkJTIwcG90YXRvZXMlMjBncmVlbnN8ZW58MXwwfHx8MTc5ODQwODk0M3ww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Gina's Auckland", "url" => "https://unsplash.com/@ginasauckland?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "fries" => [
            ["url" => "https://images.unsplash.com/photo-1518013431117-eb1465fa5752?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8ZnJlbmNoJTIwZnJpZXN8ZW58MXwwfHx8MTc5ODQwNTI3OXww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Pixzolo Photography", "url" => "https://unsplash.com/@pixzolo?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "passion" => [
            ["url" => "https://images.unsplash.com/photo-1546751706-81c567470489?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NHx8cGFzc2lvbiUyMGZydWl0JTIwanVpY2V8ZW58MXwwfHx8MTc5ODQwODk0NHww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Bảo Ngọc Hồ", "url" => "https://unsplash.com/@veronica_ngoc?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "mango" => [
            ["url" => "https://images.unsplash.com/photo-1619898804188-e7bad4bd2127?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8bWFuZ28lMjBqdWljZXxlbnwxfDB8fHwxNzk4NDA4OTQ1fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Jyoti Singh", "url" => "https://unsplash.com/@econut?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "tamarind" => [
            ["url" => "https://images.unsplash.com/photo-1727989820806-b89956a54351?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NHx8dGFtYXJpbmQlMjBqdWljZXxlbnwxfDB8fHwxNzk4NDA4OTQ2fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Richard Wang", "url" => "https://unsplash.com/@rrricharddd?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "avocado" => [
            ["url" => "https://images.unsplash.com/photo-1693042442021-41423615ce89?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8YXZvY2FkbyUyMHNtb290aGllfGVufDF8MHx8fDE3OTg0MDg5NDZ8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Dixit Dhinakaran", "url" => "https://unsplash.com/@dixitdhinakaran?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "banana" => [
            ["url" => "https://images.unsplash.com/photo-1740637372899-e27569049917?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NHx8YmFuYW5hJTIwcGVhbnV0JTIwYnV0dGVyJTIwc21vb3RoaWV8ZW58MXwwfHx8MTc5ODQwODk0N3ww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Elena Leya", "url" => "https://unsplash.com/@foodistika?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "soda" => [
            ["url" => "https://images.unsplash.com/photo-1568657624422-1b8713e79461?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8c29kYSUyMGJvdHRsZXMlMjBjb2xkfGVufDF8MHx8fDE3OTg0MDg5NDd8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Amanda Shepherd", "url" => "https://unsplash.com/@amandajudd?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "water" => [
            ["url" => "https://images.unsplash.com/photo-1550505095-81378a674395?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8M3x8Ym90dGxlZCUyMHdhdGVyfGVufDF8MHx8fDE3OTg0MDg5NDh8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Serenity Mitchell", "url" => "https://unsplash.com/@mundane?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "fruitsalad" => [
            ["url" => "https://images.unsplash.com/photo-1613082487279-1e16f1e81505?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8M3x8ZnJ1aXQlMjBzYWxhZCUyMGJvd2x8ZW58MXwwfHx8MTc5ODQwODk0OXww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Adél Grőber", "url" => "https://unsplash.com/@ninszi?utm_source=black_pepper&utm_medium=referral"]],
        ],
        "kaimati" => [
            ["url" => "https://images.unsplash.com/photo-1699865580838-8347da7f218c?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8ZnJpZWQlMjBkb3VnaCUyMGJhbGxzJTIwc3lydXB8ZW58MXwwfHx8MTc5ODQwODk1MHww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Đặng Duyên", "url" => "https://unsplash.com/@lm_____turtle02?utm_source=black_pepper&utm_medium=referral"]],
        ],
    ];
}
