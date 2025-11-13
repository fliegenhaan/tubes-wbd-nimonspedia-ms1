from faker import Faker
import random
import bcrypt
from datetime import datetime, timedelta
import os

fake = Faker()

# Try to add commerce provider (if exists)
try:
    import faker_commerce
    fake.add_provider(faker_commerce.Provider)
    COMMERCE_AVAILABLE = hasattr(fake, "ecommerce_name")
except Exception:
    COMMERCE_AVAILABLE = False

# Manual fallback
PRODUCT_NAMES = [
    "Wireless Headphones", "Gaming Mouse", "Mechanical Keyboard",
    "Smartwatch", "Laptop Sleeve", "Phone Stand", "Bluetooth Speaker",
    "LED Monitor", "USB-C Hub", "External Hard Drive",
    "Action Camera", "Power Bank", "Smart TV", "Fitness Tracker",
    "Mini Drone", "VR Headset", "Portable SSD", "Noise Cancelling Earbuds"
]

def get_product_name():
    """Universal safe product name generator"""
    if COMMERCE_AVAILABLE:
        try:
            return fake.ecommerce_name()
        except Exception:
            pass
    return random.choice(PRODUCT_NAMES)



def hash_password(password: str) -> str:
    # Use bcrypt to match PHP's password_hash()
    # Cost factor 12 matches constants.php
    salt = bcrypt.gensalt(rounds=12)
    hashed = bcrypt.hashpw(password.encode('utf-8'), salt)
    # Convert $2b$ to $2y$ for PHP compatibility
    hashed_str = hashed.decode('utf-8')
    if hashed_str.startswith('$2b$'):
        hashed_str = '$2y$' + hashed_str[4:]
    return hashed_str

def sanitize(text: str) -> str:
    # Escape kutip tunggal dan ganti newline
    return text.replace("'", "''").replace("\n", ", ").strip()

def rand_dt_within(days_back: int = 180) -> datetime:
    # Random datetime dalam N hari terakhir
    now = datetime.now()
    delta_days = random.randint(0, days_back)
    base = now - timedelta(days=delta_days)
    # tambah jam/menit detik acak
    return base - timedelta(
        hours=random.randint(0, 23),
        minutes=random.randint(0, 59),
        seconds=random.randint(0, 59)
    )

def after(dt: datetime, min_minutes=1, max_days=7) -> datetime:
    # waktu sesudah dt
    return dt + timedelta(
        minutes=random.randint(min_minutes, min(180, max_days * 24 * 60))
    )

def fmt(dt: datetime | None) -> str:
    return "NULL" if dt is None else f"'{dt.strftime('%Y-%m-%d %H:%M:%S')}'"


def sql_quote(text: str | None) -> str:
    """Return sanitized quoted string or NULL."""
    if text is None:
        return "NULL"
    clean = sanitize(text)
    if clean == "":
        return "NULL"
    return f"'{clean}'"

# Seed Generator
class Counters:
    def __init__(self):
        self.user_id = 0
        self.store_id = 0
        self.category_id = 0
        self.product_id = 0
        self.cart_item_id = 0
        self.order_id = 0
        self.order_item_id = 0

def insert_users(sql_lines, num_buyers=5, num_sellers=5):
    buyers = []
    sellers = []
    user_counter = 0

    # BUYERS
    for _ in range(num_buyers):
        user_counter += 1
        email = fake.email()
        password = hash_password('password123')
        role = 'BUYER'
        username = fake.user_name()
        name = sanitize(fake.name())
        address = sanitize(fake.address())
        balance = random.randint(0, 100_000)

        sql_lines.append(
            f"INSERT INTO users (user_id, email, user_password, user_role, username, name, user_address, balance) "
            f"VALUES ({user_counter}, '{email}', '{password}', '{role}', '{username}', '{name}', '{address}', {balance});"
        )
        buyers.append({'id': user_counter, 'role': role})

    # SELLERS
    for _ in range(num_sellers):
        user_counter += 1
        email = fake.email()
        password = hash_password('password123')
        role = 'SELLER'
        username = fake.user_name()
        name = sanitize(fake.name())
        address = sanitize(fake.address())
        # Seller balance will be synced with store balance via trigger
        # Initialize to 0, will be updated when store is created
        balance = 0

        sql_lines.append(
            f"INSERT INTO users (user_id, email, user_password, user_role, username, name, user_address, balance) "
            f"VALUES ({user_counter}, '{email}', '{password}', '{role}', '{username}', '{name}', '{address}', {balance});"
        )
        sellers.append({'id': user_counter, 'role': role})

    return buyers, sellers


def insert_stores(sql_lines, sellers):
    stores = []
    for seller in sellers:
        store_name = sanitize(fake.company())
        description = sanitize(fake.text(max_nb_chars=200))
        logo_path = "https://picsum.photos/" + str(random.randint(100, 300))
        if logo_path != 'NULL':
            logo_path = f"'{logo_path}'"
        # Store balance - will auto-sync to user.balance via trigger
        balance = random.randint(0, 50_000)
        sql = (
            f"INSERT INTO store (user_id, store_name, store_description, store_logo_path, balance) "
            f"VALUES ({seller['id']}, '{store_name}', '{description}', {logo_path}, {balance}) "
            f"RETURNING store_id;"
        )
        sql_lines.append(sql)
        stores.append({'id': f"(SELECT currval('store_store_id_seq'))", 'user_id': seller['id']})
    return stores

def insert_categories(sql_lines, num_categories=10):
    categories = []
    used_names = set()
    attempts = 0
    max_attempts = num_categories * 3  # Allow more attempts to find unique names
    
    while len(categories) < num_categories and attempts < max_attempts:
        attempts += 1
        name = fake.word().capitalize().replace("'", "''")
        
        # Skip if already used
        if name in used_names:
            continue
            
        used_names.add(name)
        sql = "INSERT INTO category (category_name) VALUES ('{}') ON CONFLICT (category_name) DO NOTHING;".format(name)
        sql_lines.append(sql)
        categories.append({'id': "(SELECT currval('category_category_id_seq'))", 'name': name})
    
    return categories

def insert_products(sql_lines, stores, categories, products_per_store=5):
    products = []
    for store in stores:
        for _ in range(products_per_store):
            name        = get_product_name().replace("'", "''")
            description = fake.text(max_nb_chars=300).replace("'", "''")
            price       = random.randint(1000, 100_000)
            stock       = random.randint(1, 100)
            image_path  = "https://picsum.photos/" + str(random.randint(100, 300)) + "/" + str(random.randint(100, 300))
            if image_path != 'NULL':
                image_path = f"'{image_path}'"

            sql = (
                f"INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) "
                f"VALUES ({store['id']}, '{name}', '{description}', {price}, {stock}, {image_path});"
            )
            sql_lines.append(sql)
            products.append({
                'id': "(SELECT currval('product_product_id_seq'))",
                'store_id': store['id']
            })
    return products

def insert_category_items(sql_lines, categories, products):
    for product in products:
        # Assign 1-3 random categories to each product
        num_cats = random.randint(1, 3)
        selected_cats = random.sample(categories, num_cats)
        for cat in selected_cats:
            sql = "INSERT INTO category_item (category_id, product_id) VALUES ({}, {}) ON CONFLICT DO NOTHING;".format(cat['id'], product['id'])
            sql_lines.append(sql)

def insert_cart_items(sql_lines, buyers, products, items_per_buyer=3):
    for buyer in buyers:
        # Select random products
        selected_products = random.sample(products, min(len(products), items_per_buyer))
        for prod in selected_products:
            quantity = random.randint(1, 5)
            sql = "INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES ({}, {}, {});".format(buyer['id'], prod['id'], quantity)
            sql_lines.append(sql)

def insert_orders(sql_lines, buyers, stores, orders_per_buyer=2):
    orders = []
    possible_statuses = [
        'waiting_approval',
        'approved',
        'rejected',
        'on_delivery',
        'received',
        'refund_requested',
        'refunded',
        'refund_rejected'
    ]

    for buyer in buyers:
        for _ in range(orders_per_buyer):
            store = random.choice(stores)
            total_price = random.randint(5000, 50000)
            shipping_address = sanitize(fake.address().replace('\n', ', '))
            status = random.choice(possible_statuses)

            base_dt = rand_dt_within(160)
            confirmed_dt = None
            delivery_dt = None
            received_dt = None
            refund_request_dt = None
            refund_decision_dt = None
            release_dt = None

            held_amount = total_price
            reject_reason_sql = "NULL"
            refund_reason_sql = "NULL"
            refund_response_sql = "NULL"

            if status in ['approved', 'on_delivery', 'received', 'refund_requested', 'refunded', 'refund_rejected']:
                confirmed_dt = after(base_dt, min_minutes=30, max_days=3)

            if status in ['on_delivery', 'received']:
                delivery_dt = after(confirmed_dt or base_dt, min_minutes=60, max_days=5)

            if status == 'received':
                received_dt = after(delivery_dt or confirmed_dt or base_dt, min_minutes=120, max_days=4)
                release_dt = received_dt
                held_amount = 0

            if status == 'rejected':
                reject_reason_sql = sql_quote(fake.sentence(nb_words=10))
                release_dt = after(base_dt, min_minutes=45, max_days=2)
                held_amount = 0

            if status in ['refund_requested', 'refunded', 'refund_rejected']:
                refund_reason_sql = sql_quote(fake.sentence(nb_words=12))
                refund_request_dt = after(confirmed_dt or base_dt, min_minutes=45, max_days=6)

            if status == 'refunded':
                refund_decision_dt = after(refund_request_dt or (confirmed_dt or base_dt), min_minutes=30, max_days=3)
                refund_response_sql = sql_quote(fake.sentence(nb_words=10))
                release_dt = refund_decision_dt
                held_amount = 0

            if status == 'refund_rejected':
                refund_decision_dt = after(refund_request_dt or (confirmed_dt or base_dt), min_minutes=30, max_days=3)
                refund_response_sql = sql_quote(fake.sentence(nb_words=10))

            balance_released_at_sql = fmt(release_dt)
            confirmed_at_sql = fmt(confirmed_dt)
            delivery_time_sql = fmt(delivery_dt)
            received_at_sql = fmt(received_dt)
            refund_requested_at_sql = fmt(refund_request_dt)
            refund_decision_at_sql = fmt(refund_decision_dt)

            sql = (
                "INSERT INTO orders "
                "(buyer_id, store_id, total_price, shipping_address, order_status, reject_reason, held_amount, "
                "refund_reason, refund_response, refund_requested_at, refund_decision_at, balance_released_at, "
                "confirmed_at, delivery_time, received_at) "
                f"VALUES ({buyer['id']}, {store['id']}, {total_price}, '{shipping_address}', '{status}', {reject_reason_sql}, "
                f"{held_amount}, {refund_reason_sql}, {refund_response_sql}, {refund_requested_at_sql}, {refund_decision_at_sql}, "
                f"{balance_released_at_sql}, {confirmed_at_sql}, {delivery_time_sql}, {received_at_sql});"
            )

            sql_lines.append(sql)
            orders.append({'id': "(SELECT currval('orders_order_id_seq'))", 'buyer_id': buyer['id'], 'store_id': store['id']})

    return orders

def insert_order_items(sql_lines, orders, products):
    for order in orders:
        # Select random products from the store of the order
        store_products = [p for p in products if p['store_id'] == order['store_id']]
        if not store_products:
            continue
        num_items = random.randint(1, 3)
        selected_products = random.sample(store_products, min(len(store_products), num_items))
        for prod in selected_products:
            quantity = random.randint(1, 3)
            price_at_order = random.randint(1000, 50000)
            subtotal = quantity * price_at_order
            sql = "INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ({}, {}, {}, {}, {});".format(order['id'], prod['id'], quantity, price_at_order, subtotal)
            sql_lines.append(sql)

# Main
def main():
    print("Membuat init_db_with_tuples.sql...")

    schema_path = os.path.join('init', 'init_db.sql')
    output_path = os.path.join('init', 'init_db_with_tuples.sql')

    with open(schema_path, 'r', encoding='utf-8') as f:
        schema_sql = f.read().rstrip()

    seeds = []
    seeds.append("\n-- ==========================================================")
    seeds.append("-- DATA SEED (Generated automatically with realistic timestamps)")
    seeds.append("-- ==========================================================\n")
    seeds.append("-- Password default untuk semua user adalah password123\n")

    # ---------- 1. Users ----------
    buyers, sellers = insert_users(seeds, num_buyers=8, num_sellers=6)

    # ---------- 2. Stores ----------
    stores = insert_stores(seeds, sellers)

    # ---------- 3. Categories ----------
    categories = insert_categories(seeds, num_categories=12)

    # ---------- 4. Products ----------
    products = insert_products(seeds, stores, categories, products_per_store=6)

    # ---------- 5. Category-Item links ----------
    insert_category_items(seeds, categories, products)

    # ---------- 6. Cart items ----------
    insert_cart_items(seeds, buyers, products, items_per_buyer=4)

    # ---------- 7. Orders ----------
    orders = insert_orders(seeds, buyers, stores, orders_per_buyer=2)

    # ---------- 8. Order items ----------
    insert_order_items(seeds, orders, products)

    # ---------- 9. Sync sequences ----------
    seeds.append("\n-- Sync sequences to max(id)+1")
    seqs = [
        ('users_user_id_seq',      'user_id',      'users'),
        ('store_store_id_seq',     'store_id',     'store'),
        ('category_category_id_seq','category_id', 'category'),
        ('product_product_id_seq', 'product_id',   'product'),
        ('cart_item_cart_item_id_seq','cart_item_id','cart_item'),
        ('orders_order_id_seq',    'order_id',     'orders'),
        ('order_items_order_item_id_seq','order_item_id','order_items'),
    ]
    for seq, col, tbl in seqs:
        seeds.append(
            f"SELECT setval('{seq}', COALESCE((SELECT MAX({col}) FROM {tbl}), 0) + 1, false);"
        )

    # ---------- 10. Write file ----------
    merged = schema_sql + "\n\n" + "\n".join(seeds) + "\n"
    with open(output_path, 'w', encoding='utf-8') as f:
        f.write(merged)

    print(f"Done. Written: {output_path}")

if __name__ == '__main__':
    main()