-- ==========================================================
--  DATABASE SCHEMA
-- ==========================================================

-- ENUM TYPES
CREATE TYPE type_role AS ENUM ('BUYER', 'SELLER');
CREATE TYPE type_status AS ENUM (
    'waiting_approval',
    'approved',
    'rejected',
    'on_delivery',
    'received',
    'refund_requested',
    'refunded',
    'refund_rejected'
);

-- ==========================================================
--  TABLE: users
-- ==========================================================
CREATE TABLE users (
    user_id SERIAL PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    user_password VARCHAR(255) NOT NULL,
    user_role type_role NOT NULL,
    username VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    user_address TEXT,
    balance INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_user_email ON users(email);

-- ==========================================================
--  TABLE: store
-- ==========================================================
CREATE TABLE store (
    store_id SERIAL PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    store_name VARCHAR(255) UNIQUE NOT NULL,
    store_description TEXT,
    store_logo_path TEXT,
    balance INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_store_user FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE
);

CREATE INDEX idx_store_user_id ON store(user_id);
CREATE INDEX idx_store_name ON store(store_name);

-- ==========================================================
--  TABLE: product
-- ==========================================================
CREATE TABLE product (
    product_id SERIAL PRIMARY KEY,
    store_id INT NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    product_description TEXT,
    price INT NOT NULL CHECK (price >= 0),
    stock INT NOT NULL CHECK (stock >= 0),
    main_image_path TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP DEFAULT NULL,
    CONSTRAINT fk_product_store FOREIGN KEY (store_id)
        REFERENCES store(store_id)
        ON DELETE CASCADE
);

CREATE INDEX idx_product_store_id ON product(store_id);
CREATE INDEX idx_product_name ON product(product_name);

-- ==========================================================
--  TABLE: cart_item
-- ==========================================================
CREATE TABLE cart_item (
    cart_item_id SERIAL PRIMARY KEY,
    buyer_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL CHECK (quantity > 0),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cart_user FOREIGN KEY (buyer_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_cart_product FOREIGN KEY (product_id)
        REFERENCES product(product_id)
        ON DELETE CASCADE
);

CREATE INDEX idx_cart_buyer_id ON cart_item(buyer_id);
CREATE INDEX idx_cart_product_id ON cart_item(product_id);

-- ==========================================================
--  TABLE: category
-- ==========================================================
CREATE TABLE category (
    category_id SERIAL PRIMARY KEY,
    category_name VARCHAR(255) UNIQUE NOT NULL
);

CREATE INDEX idx_category_name ON category(category_name);

-- ==========================================================
--  TABLE: category_item (Many-to-Many Category <-> Product)
-- ==========================================================
CREATE TABLE category_item (
    category_id INT NOT NULL,
    product_id INT NOT NULL,
    PRIMARY KEY (category_id, product_id),
    CONSTRAINT fk_category_item_category FOREIGN KEY (category_id)
        REFERENCES category(category_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_category_item_product FOREIGN KEY (product_id)
        REFERENCES product(product_id)
        ON DELETE CASCADE
);

CREATE INDEX idx_category_item_category_id ON category_item(category_id);
CREATE INDEX idx_category_item_product_id ON category_item(product_id);

-- ==========================================================
--  TABLE: orders
-- ==========================================================
CREATE TABLE orders (
    order_id SERIAL PRIMARY KEY,
    buyer_id INT NOT NULL,
    store_id INT NOT NULL,
    total_price INT NOT NULL CHECK (total_price >= 0),
    shipping_address TEXT NOT NULL,
    order_status type_status NOT NULL DEFAULT 'waiting_approval',
    reject_reason TEXT,
    held_amount INT NOT NULL DEFAULT 0,
    refund_reason TEXT,
    refund_response TEXT,
    refund_requested_at TIMESTAMP,
    refund_decision_at TIMESTAMP,
    balance_released_at TIMESTAMP,
    confirmed_at TIMESTAMP,
    delivery_time TIMESTAMP,
    received_at TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_buyer FOREIGN KEY (buyer_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_order_store FOREIGN KEY (store_id)
        REFERENCES store(store_id)
        ON DELETE CASCADE
);

CREATE INDEX idx_order_buyer_id ON orders(buyer_id);
CREATE INDEX idx_order_store_id ON orders(store_id);
CREATE INDEX idx_type_status ON orders(order_status);

-- ==========================================================
--  TABLE: order_items
-- ==========================================================
CREATE TABLE order_items (
    order_item_id SERIAL PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL CHECK (quantity > 0),
    price_at_order INT NOT NULL CHECK (price_at_order >= 0),
    subtotal INT NOT NULL CHECK (subtotal >= 0),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id)
        REFERENCES orders(order_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id)
        REFERENCES product(product_id)
        ON DELETE CASCADE
);

CREATE INDEX idx_order_items_order_id ON order_items(order_id);
CREATE INDEX idx_order_items_product_id ON order_items(product_id);

-- ==========================================================
-- TRIGGERS FOR BALANCE SYNCHRONIZATION
-- ==========================================================

-- Trigger function to sync store balance to seller's user balance
-- When store.balance changes, update the corresponding user.balance
CREATE OR REPLACE FUNCTION sync_store_balance_to_user()
RETURNS TRIGGER AS $$
BEGIN
    -- Update user balance to match store balance for sellers
    UPDATE users 
    SET balance = NEW.balance,
        updated_at = CURRENT_TIMESTAMP
    WHERE user_id = NEW.user_id 
      AND user_role = 'SELLER';
    
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Trigger: Execute after store balance is updated
CREATE TRIGGER trg_sync_store_balance_to_user
    AFTER UPDATE OF balance ON store
    FOR EACH ROW
    WHEN (OLD.balance IS DISTINCT FROM NEW.balance)
    EXECUTE FUNCTION sync_store_balance_to_user();

-- Trigger function to sync user balance to store balance
-- When a seller's user.balance changes, update the corresponding store.balance
CREATE OR REPLACE FUNCTION sync_user_balance_to_store()
RETURNS TRIGGER AS $$
BEGIN
    -- Only sync if user is a seller and has a store
    IF NEW.user_role = 'SELLER' THEN
        UPDATE store 
        SET balance = NEW.balance,
            updated_at = CURRENT_TIMESTAMP
        WHERE user_id = NEW.user_id;
    END IF;
    
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Trigger: Execute after user balance is updated for sellers
CREATE TRIGGER trg_sync_user_balance_to_store
    AFTER UPDATE OF balance ON users
    FOR EACH ROW
    WHEN (NEW.user_role = 'SELLER' AND OLD.balance IS DISTINCT FROM NEW.balance)
    EXECUTE FUNCTION sync_user_balance_to_store();

-- Trigger function to initialize seller balance when store is created
-- Ensure user.balance matches store.balance on store creation
CREATE OR REPLACE FUNCTION init_seller_balance_on_store_create()
RETURNS TRIGGER AS $$
BEGIN
    -- Set seller's user balance to match initial store balance
    UPDATE users 
    SET balance = NEW.balance,
        updated_at = CURRENT_TIMESTAMP
    WHERE user_id = NEW.user_id 
      AND user_role = 'SELLER';
    
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Trigger: Execute after a new store is created
CREATE TRIGGER trg_init_seller_balance_on_store_create
    AFTER INSERT ON store
    FOR EACH ROW
    EXECUTE FUNCTION init_seller_balance_on_store_create();

-- ==========================================================
-- END OF SCHEMA
-- ==========================================================
