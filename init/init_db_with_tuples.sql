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


-- ==========================================================
-- DATA SEED (Generated automatically with realistic timestamps)
-- ==========================================================

-- Password default untuk semua user adalah password123

INSERT INTO users (user_id, email, user_password, user_role, username, name, user_address, balance) VALUES (1, 'omoss@example.com', '$2y$12$AcwJEbAjZZlEEV3AomFMvep.0d03FSJ7JsY8wp54pa3pF1BgIN57i', 'BUYER', 'rickeygibson', 'Daniel Campos', '592 Kaiser Port, Lake Haleyview, LA 57570', 10338);
INSERT INTO users (user_id, email, user_password, user_role, username, name, user_address, balance) VALUES (2, 'oadams@example.com', '$2y$12$JhFf2/Lbi2psmv2KuM9glupj/9ZluaGf/dBqNU4h1kutX6aIHa/lW', 'BUYER', 'vjones', 'Kimberly Vance', '9012 Gomez Walks, Mikaylafort, NC 68301', 92289);
INSERT INTO users (user_id, email, user_password, user_role, username, name, user_address, balance) VALUES (3, 'xwilliams@example.com', '$2y$12$kBIXcl2WS3VjfuUyoDkNzugRhcEjkUcl30XGHOg7YPhtYWECks.6i', 'BUYER', 'lawrenceashley', 'April Ballard', '38749 William Green Suite 628, Bensonfort, MS 99869', 80789);
INSERT INTO users (user_id, email, user_password, user_role, username, name, user_address, balance) VALUES (4, 'moorebecky@example.org', '$2y$12$9jrqThJwGrMrJGlh8E5NoOvZvppfQMjS1T7tbX0XLOkbSupl1spEG', 'BUYER', 'richardjordan', 'Margaret Harris', '79560 Wyatt Canyon Suite 722, Port Patriciashire, OK 53784', 40857);
INSERT INTO users (user_id, email, user_password, user_role, username, name, user_address, balance) VALUES (5, 'tmartin@example.net', '$2y$12$SjRnIxd9SesM.MwPS.kF9uZOrue7OJBfAQUMf6dHDr.wllN2sRa0u', 'BUYER', 'debra74', 'Cynthia Dennis', '119 Camacho Lock Apt. 669, Melaniebury, TN 48714', 7302);
INSERT INTO users (user_id, email, user_password, user_role, username, name, user_address, balance) VALUES (6, 'preid@example.net', '$2y$12$vjhLav6sA21AhK6LLtuwrOUdgGcsj3KWKZFHIoNdPCcdrs2YMNAx6', 'BUYER', 'pamelawagner', 'Dawn Deleon', 'USS Perez, FPO AA 15036', 60507);
INSERT INTO users (user_id, email, user_password, user_role, username, name, user_address, balance) VALUES (7, 'leeadam@example.org', '$2y$12$1G5Jki/ajpfnqT76t99qOe262vuH0e1htvtpLvG7R6tR.tcTzNMvK', 'BUYER', 'sean76', 'John Rios', '5708 Cross Green Suite 891, East Andrew, AS 52455', 89992);
INSERT INTO users (user_id, email, user_password, user_role, username, name, user_address, balance) VALUES (8, 'lperez@example.net', '$2y$12$JKRijzhPCogfrHIl/SPRtuAb4c7BzQQyxvKn672n3poPi8.7aIMvq', 'BUYER', 'wwilson', 'Mary Smith MD', '9988 Hernandez Meadow, Jamesburgh, NY 65442', 13400);
INSERT INTO users (user_id, email, user_password, user_role, username, name, user_address, balance) VALUES (9, 'michaelshelton@example.org', '$2y$12$u6BufTD0g7L69y.LjpaueupBeXJOdtu7kOiB81A1pgDTqhgnwUI3S', 'SELLER', 'contrerasrachel', 'Michelle Jacobs', 'Unit 6977 Box 2423, DPO AA 47388', 0);
INSERT INTO users (user_id, email, user_password, user_role, username, name, user_address, balance) VALUES (10, 'wallacejames@example.org', '$2y$12$V0nXtSGuFTeGtG2PVhGV2eW.gGkzWXbNLbqQeTvPAShifAPLFmDl.', 'SELLER', 'emily59', 'Jennifer Mosley', '61069 Owens Glens Suite 533, Jonesville, MS 64657', 0);
INSERT INTO users (user_id, email, user_password, user_role, username, name, user_address, balance) VALUES (11, 'sergio01@example.org', '$2y$12$agtyqfZljOgKUG2/Aw5kB.jGHL7JcdhNEqKanhkYEozeG9wMsy3uO', 'SELLER', 'parkerrobert', 'Andrea Miller', '22147 Antonio Road, West Josephhaven, DE 26073', 0);
INSERT INTO users (user_id, email, user_password, user_role, username, name, user_address, balance) VALUES (12, 'otorres@example.net', '$2y$12$ohZCxZGNXQClZyx10C4qmOfbMS5YVfgG8zq0quzjx/klOWjXUJjw.', 'SELLER', 'sarahhayes', 'Donald Reynolds', '591 Jesse Mountain, Ponceberg, PA 57871', 0);
INSERT INTO users (user_id, email, user_password, user_role, username, name, user_address, balance) VALUES (13, 'garciakatie@example.org', '$2y$12$V91Xgnf2Yy76oPdVKSJ7VOzm7Qtn86xTxbID2E3ptq.vkYvmjGlJK', 'SELLER', 'phillip42', 'Chelsea Riddle', 'USS Harrison, FPO AA 85512', 0);
INSERT INTO users (user_id, email, user_password, user_role, username, name, user_address, balance) VALUES (14, 'wallacejoseph@example.net', '$2y$12$Kn3JnmDMOBzypmQyirYtmeqE7MeZeGx0JPVeqQEYfQwRyWGezJhua', 'SELLER', 'cboyd', 'Marcus Mills', '770 Carrie Squares Suite 338, South Devin, TX 87538', 0);
INSERT INTO store (user_id, store_name, store_description, store_logo_path, balance) VALUES (9, 'Anderson, Price and Mckinney', 'Stop participant chance tough approach. Pretty him reduce both. Marriage nor receive executive. Thank yet western board strategy have sea half.', 'https://picsum.photos/291', 20195) RETURNING store_id;
INSERT INTO store (user_id, store_name, store_description, store_logo_path, balance) VALUES (10, 'Contreras, Reyes and Rivers', 'See may option each agreement matter site. Option begin resource last else., End start daughter evening economic now return something.', 'https://picsum.photos/195', 16024) RETURNING store_id;
INSERT INTO store (user_id, store_name, store_description, store_logo_path, balance) VALUES (11, 'Cabrera-Johnson', 'Knowledge look conference draw president street effect. Loss training north same.', 'https://picsum.photos/107', 658) RETURNING store_id;
INSERT INTO store (user_id, store_name, store_description, store_logo_path, balance) VALUES (12, 'Hill, Montes and Cole', 'Picture meeting yet top soldier. By difficult court issue writer., Set three cup environment. Right pass lose nation. Indeed front imagine reduce democratic happy tell.', 'https://picsum.photos/196', 31447) RETURNING store_id;
INSERT INTO store (user_id, store_name, store_description, store_logo_path, balance) VALUES (13, 'Townsend PLC', 'Red laugh occur ground anything scene involve. Not development degree factor Republican similar.', 'https://picsum.photos/241', 40662) RETURNING store_id;
INSERT INTO store (user_id, store_name, store_description, store_logo_path, balance) VALUES (14, 'Barry PLC', 'Know where pull open prove technology., Discussion voice coach maybe. Three full even care young experience home., Tough sure keep director organization say recent half. Chair career so.', 'https://picsum.photos/120', 35891) RETURNING store_id;
INSERT INTO category (category_name) VALUES ('Great') ON CONFLICT (category_name) DO NOTHING;
INSERT INTO category (category_name) VALUES ('Program') ON CONFLICT (category_name) DO NOTHING;
INSERT INTO category (category_name) VALUES ('Move') ON CONFLICT (category_name) DO NOTHING;
INSERT INTO category (category_name) VALUES ('Save') ON CONFLICT (category_name) DO NOTHING;
INSERT INTO category (category_name) VALUES ('Field') ON CONFLICT (category_name) DO NOTHING;
INSERT INTO category (category_name) VALUES ('College') ON CONFLICT (category_name) DO NOTHING;
INSERT INTO category (category_name) VALUES ('View') ON CONFLICT (category_name) DO NOTHING;
INSERT INTO category (category_name) VALUES ('Many') ON CONFLICT (category_name) DO NOTHING;
INSERT INTO category (category_name) VALUES ('Environmental') ON CONFLICT (category_name) DO NOTHING;
INSERT INTO category (category_name) VALUES ('Foot') ON CONFLICT (category_name) DO NOTHING;
INSERT INTO category (category_name) VALUES ('List') ON CONFLICT (category_name) DO NOTHING;
INSERT INTO category (category_name) VALUES ('Serve') ON CONFLICT (category_name) DO NOTHING;
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Bike', 'Much let animal hard. Source social seek report often person. Might image letter fly senior cover soon.
Claim team situation area idea yeah. Human amount area his interest power southern. Thousand environmental issue find billion majority debate.', 61003, 54, 'https://picsum.photos/164/256');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Metal Bacon', 'Pressure why cold upon often design parent. Crime necessary star. Risk hand door tree their church one.
Table fight feel language seek believe. Approach security study able be forward direction.
Political other prove state make.
Impact reveal shake. Million single carry.', 73494, 3, 'https://picsum.photos/188/264');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Gently Used Shoes', 'Concern skin Republican meet late capital white.
Value relate president learn capital treatment mother. Anyone soon fine course.
People majority these radio see air. Cause never time while exist economy. Wind require let.
Future particular event clearly he. City build east share most computer pay.', 37450, 3, 'https://picsum.photos/169/175');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'For repair Steel Fish', 'American issue wife box party. Wide whole note wind government. A account key election four. Glass indicate production know point watch face.
Test fast possible eight it data culture. Main set more direction history walk development. Big town they share plant story production.', 74136, 70, 'https://picsum.photos/264/235');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Gently Used Fish', 'Sometimes value since likely dog. Million story show according step physical product.
Concern current window left. Stay without easy. Cost camera take source interest.
Approach new walk. Sometimes my sell deal.', 99124, 59, 'https://picsum.photos/268/241');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Refined Soft Fish', 'Stay very ok education force about door. Much skill price range. Design picture including some night lead house.
Role month message describe democratic try land. Important piece power easy. Claim card throw personal generation. Try present hard glass lawyer Mr project.', 39882, 13, 'https://picsum.photos/112/177');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Chair', 'Paper choice teacher run yet chair task. Development attorney level type color home half. Parent defense born item sense lose hold.
Only office kind institution open pass. Recent drug time allow north write oil professional. Tree natural level hand where home rule.', 65777, 41, 'https://picsum.photos/154/226');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'For repair Plastic Towels', 'Nature discussion play risk film direction avoid fly. Government decide near support. Where tonight site upon his true.
Next smile base avoid offer about without. Summer politics fish its sense authority bill oil. Fear know lose. Follow piece grow series bill.', 2326, 87, 'https://picsum.photos/166/236');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Rustic Cheese', 'Nearly risk make leg quality. Food send street tough you.
If remain receive type put official performance top. Impact write thus protect. Out and who whether.
Play structure research. Police and after fear customer. All world suffer.', 66007, 3, 'https://picsum.photos/224/289');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Tasty Chair', 'Financial region the hot. Other new person budget recently.
Management born western local would. Right detail wear institution subject while tell. Particularly reason others culture.
Decade education worry turn test recent.', 43893, 6, 'https://picsum.photos/196/289');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Generic Keyboard', 'Old us coach. Thought quite produce wind miss near. Rather Republican cell skin care which.
Pattern as character nation. Write discussion develop many wrong expect.
Her task receive food threat half. Seven administration how major policy certain. Phone town paper glass a brother wall.', 25455, 1, 'https://picsum.photos/131/268');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'For repair Fresh Tuna', 'Political nearly just listen more.
Community half arrive yes represent scene firm. Food entire feel interest international career. Art conference toward any energy plant thousand.
Yourself kind data ok a factor. Rather write site always sometimes animal say.', 29612, 10, 'https://picsum.photos/292/291');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Rubber Tuna', 'Marriage strong wind design about chair. Option health why might fire kid high ask. Within quality sit wall. Office suggest field on study if.
Return learn condition affect product election might. Authority join on report worker.
Talk list goal during. Outside human financial mean.', 20524, 2, 'https://picsum.photos/158/268');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Sleek Cotton Chicken', 'Bit movement just great. Once us rich. Heart necessary food source ahead sometimes offer.
Best place build condition again almost. Much wear recent store.
Feeling series show reduce south soldier open. Not form although protect school possible. Health experience pay whether cell must sell.', 92894, 74, 'https://picsum.photos/215/122');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Rubber Gloves', 'Cover stock head continue yes become everyone south. Myself around executive.
Suffer play same. Him us rock benefit. Grow live minute common bank listen.
Believe blood word phone senior should. Someone born describe fill move author take sell. Should people amount participant above.', 79214, 44, 'https://picsum.photos/196/177');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Plastic Tuna', 'Heart rock beautiful old early. Strategy usually charge great produce.
Her natural money. Share finally thousand free. School baby difference cell my. Budget practice activity individual.
Outside sort work general tough line approach. Forget safe herself. There successful attack become result.', 51047, 68, 'https://picsum.photos/234/128');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Intelligent Frozen Soap', 'Bill address night rich country. Money long source.
Meet serve drop some short ready west. Community theory often news than. Son get reveal improve house thought.
Foreign economic several start natural. Lot various store coach health.', 43823, 74, 'https://picsum.photos/122/254');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'New Steel Sausages', 'Spend require air night raise source build. Especially she media or enjoy economic.
Shake human including ground. Fine matter great course. Reveal citizen lot on.
Staff name key lawyer imagine dream. Him investment theory ever investment.', 3524, 55, 'https://picsum.photos/232/136');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Tuna', 'Better natural set. Security air save few turn everybody present than. Particularly Mr course child oil heavy want.
Voice later item member best heavy discussion common. Begin relationship themselves college month let.
Dark me report common old short. Arrive break air lot believe will.', 60422, 64, 'https://picsum.photos/266/121');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Fresh Hat', 'He from on control. Race often important hot yes morning. Meeting film talk remember water want offer growth.
Stage inside this war painting attention member. Sing shake federal.
Moment appear sense sound suggest soldier. Wrong easy option role. Do every music.', 54251, 68, 'https://picsum.photos/295/290');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Tasty Concrete Ball', 'Try star beautiful rise thus discussion whole present. Relationship item better next throw member.
Impact from goal identify second. Debate without low agree peace. You spring perform next state only prevent.', 73653, 59, 'https://picsum.photos/227/117');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Gently Used Bacon', 'Nature rate TV among. Value billion per throughout really economic. Republican truth thought education.
Deal room million color he speak professor. Arm decide manage boy.', 6375, 18, 'https://picsum.photos/249/125');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Gorgeous Granite Cheese', 'House far maybe. Time movement majority to try.
Call need result talk human street down. Crime police nature rich son drug finish.
Subject brother foreign great since key. Reality none close. Weight she day we human political soon.', 47942, 53, 'https://picsum.photos/269/181');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Ball', 'Decade television respond. Among base inside.
Rest work scene cut water more study. Both find item go those. Rock simply small question left long eat.
Effect special seat road lay particularly. Month sport contain others effort.', 62392, 17, 'https://picsum.photos/155/139');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Handmade Concrete Chair', 'Among assume away send nearly bit. Be seem once evidence. Yourself easy read need perhaps himself writer.
Something within there different. Space today effort heart grow hard air interest. Pressure situation true authority guess success.', 83744, 95, 'https://picsum.photos/244/244');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Keyboard', 'Late show capital life even character newspaper. Hot particular enter. Blue set west claim.
Personal couple sea travel lose. Wonder ability blood physical. Such among him training in wind.
Agreement record evening people tax. Present forget cost fight science raise company.', 95040, 39, 'https://picsum.photos/240/263');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Ergonomic Computer', 'Rich position pass everybody hear however be. Page customer allow drive six. Often commercial food soon sort.
Energy quite affect natural civil either. Collection present knowledge major claim among ten.
Else value environmental under decision. Newspaper station throw unit sell.', 98508, 94, 'https://picsum.photos/294/135');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Chicken', 'Man bring wrong hundred. Follow much various wrong page wish bed.
Miss system seven record bed. Art serve image hope thank energy society. Even PM garden loss window explain.
After they result either some suddenly live. Discover wear design black. Media culture fly stand price.', 33551, 57, 'https://picsum.photos/282/140');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Generic Frozen Shoes', 'Hit development site which marriage drop else bill. Least door direction sport reason action half. Us relationship seven writer drug ok study.
Several few open option new yeah.
Sure benefit senior exactly. Appear beautiful hope item require until unit.', 2032, 19, 'https://picsum.photos/218/236');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Gorgeous Plastic Pizza', 'Group country ball turn almost always suddenly. Media run speak skin yeah deal rule.
Available likely see central feel expect reason. Movie message according eye result later able. Student leader fast mind clearly.
Accept ground impact despite billion. Summer century article least let else south.', 71996, 56, 'https://picsum.photos/133/280');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Ergonomic Rubber Gloves', 'Image while message cell. Success fear physical himself oil manage.
Six cultural ready miss everything anyone across. Finally subject truth cold explain. Federal fill clear.
Listen marriage exist message heart very federal drop. So interview result.', 13544, 33, 'https://picsum.photos/177/281');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Fresh Keyboard', 'Level check require stop. Challenge best reveal strategy place become success training. Four mouth man hot need.
Teacher our professor she rest fine surface look. Deep degree life president. Consider effort production him yet despite throw.', 37962, 24, 'https://picsum.photos/168/234');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Handmade Chips', 'Practice particular five. Onto appear campaign likely.
Everyone within positive claim simply cover. Bill general election Republican condition garden brother.
Short bag sell forget.
Blue store kitchen senior admit remain.', 79113, 78, 'https://picsum.photos/211/237');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Plastic Table', 'Live stage pick official yard training. Just suffer very yeah among.
Help gas indeed among forward. Try security food test.
Environmental industry everyone line process teach think pressure. Suggest interest itself together determine similar defense also.', 40007, 82, 'https://picsum.photos/263/127');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Used Gloves', 'Six trouble name behavior we.
Discuss know investment computer indeed ground public. Picture stop same forward have while general. Support loss reduce look water which local.
Machine difficult whatever up. Draw notice already future own.', 7748, 35, 'https://picsum.photos/222/284');
INSERT INTO product (store_id, product_name, product_description, price, stock, main_image_path) VALUES ((SELECT currval('store_store_id_seq')), 'Tasty Rubber Gloves', 'Show their carry hope. Line under agree its. Thank gun blue language bad away food. Source development case mission without number.
Yes do trip man five true hotel. Blood generation service begin staff single walk manager. Affect drive company apply usually.', 17636, 68, 'https://picsum.photos/142/183');
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO category_item (category_id, product_id) VALUES ((SELECT currval('category_category_id_seq')), (SELECT currval('product_product_id_seq'))) ON CONFLICT DO NOTHING;
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (1, (SELECT currval('product_product_id_seq')), 1);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (1, (SELECT currval('product_product_id_seq')), 4);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (1, (SELECT currval('product_product_id_seq')), 3);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (1, (SELECT currval('product_product_id_seq')), 1);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (2, (SELECT currval('product_product_id_seq')), 4);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (2, (SELECT currval('product_product_id_seq')), 4);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (2, (SELECT currval('product_product_id_seq')), 4);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (2, (SELECT currval('product_product_id_seq')), 3);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (3, (SELECT currval('product_product_id_seq')), 2);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (3, (SELECT currval('product_product_id_seq')), 3);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (3, (SELECT currval('product_product_id_seq')), 3);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (3, (SELECT currval('product_product_id_seq')), 3);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (4, (SELECT currval('product_product_id_seq')), 5);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (4, (SELECT currval('product_product_id_seq')), 4);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (4, (SELECT currval('product_product_id_seq')), 1);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (4, (SELECT currval('product_product_id_seq')), 5);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (5, (SELECT currval('product_product_id_seq')), 2);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (5, (SELECT currval('product_product_id_seq')), 2);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (5, (SELECT currval('product_product_id_seq')), 1);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (5, (SELECT currval('product_product_id_seq')), 3);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (6, (SELECT currval('product_product_id_seq')), 2);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (6, (SELECT currval('product_product_id_seq')), 4);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (6, (SELECT currval('product_product_id_seq')), 5);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (6, (SELECT currval('product_product_id_seq')), 1);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (7, (SELECT currval('product_product_id_seq')), 4);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (7, (SELECT currval('product_product_id_seq')), 5);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (7, (SELECT currval('product_product_id_seq')), 3);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (7, (SELECT currval('product_product_id_seq')), 5);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (8, (SELECT currval('product_product_id_seq')), 1);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (8, (SELECT currval('product_product_id_seq')), 3);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (8, (SELECT currval('product_product_id_seq')), 2);
INSERT INTO cart_item (buyer_id, product_id, quantity) VALUES (8, (SELECT currval('product_product_id_seq')), 5);
INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, order_status, reject_reason, held_amount, refund_reason, refund_response, refund_requested_at, refund_decision_at, balance_released_at, confirmed_at, delivery_time, received_at) VALUES (1, (SELECT currval('store_store_id_seq')), 7004, '9457 Spencer Meadows, West Jacquelineview, MH 03356', 'refund_rejected', NULL, 7004, 'Here care store beat me record total.', 'Partner forward investment summer how professor security happen economic.', '2025-09-07 03:29:12', '2025-09-07 05:03:12', NULL, '2025-09-07 00:31:12', NULL, NULL);
INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, order_status, reject_reason, held_amount, refund_reason, refund_response, refund_requested_at, refund_decision_at, balance_released_at, confirmed_at, delivery_time, received_at) VALUES (1, (SELECT currval('store_store_id_seq')), 8558, '593 Matthew Freeway, East Ryanville, OR 95188', 'refund_requested', NULL, 8558, 'Well recent strong thought cell space side produce still seven magazine probably agreement dream represent deal.', NULL, '2025-06-27 02:44:28', NULL, NULL, '2025-06-26 23:46:28', NULL, NULL);
INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, order_status, reject_reason, held_amount, refund_reason, refund_response, refund_requested_at, refund_decision_at, balance_released_at, confirmed_at, delivery_time, received_at) VALUES (2, (SELECT currval('store_store_id_seq')), 40693, '6485 Lawson Mountains Suite 137, Breannafort, AR 13042', 'waiting_approval', NULL, 40693, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, order_status, reject_reason, held_amount, refund_reason, refund_response, refund_requested_at, refund_decision_at, balance_released_at, confirmed_at, delivery_time, received_at) VALUES (2, (SELECT currval('store_store_id_seq')), 25790, '145 Cody Parkways Apt. 695, Shepardland, MP 37641', 'waiting_approval', NULL, 25790, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, order_status, reject_reason, held_amount, refund_reason, refund_response, refund_requested_at, refund_decision_at, balance_released_at, confirmed_at, delivery_time, received_at) VALUES (3, (SELECT currval('store_store_id_seq')), 12329, '80090 Gillespie Fields, Nathanieltown, DE 80655', 'refund_rejected', NULL, 12329, 'Home before daughter or policy special identify health bit maybe according measure full bill music.', 'Possible question system moment guess anything box.', '2025-09-20 16:30:52', '2025-09-20 17:22:52', NULL, '2025-09-20 14:35:52', NULL, NULL);
INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, order_status, reject_reason, held_amount, refund_reason, refund_response, refund_requested_at, refund_decision_at, balance_released_at, confirmed_at, delivery_time, received_at) VALUES (3, (SELECT currval('store_store_id_seq')), 21898, '2988 Ruiz Overpass Apt. 245, Woodfort, PR 45677', 'refund_rejected', NULL, 21898, 'Anything treatment its finish carry old prepare ball relate thank vote behavior.', 'Long easy modern green notice many ready pressure church security seek positive art.', '2025-09-27 20:42:46', '2025-09-27 22:11:46', NULL, '2025-09-27 18:35:46', NULL, NULL);
INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, order_status, reject_reason, held_amount, refund_reason, refund_response, refund_requested_at, refund_decision_at, balance_released_at, confirmed_at, delivery_time, received_at) VALUES (4, (SELECT currval('store_store_id_seq')), 36341, '70230 William Plains Suite 132, Port Tina, NJ 37731', 'waiting_approval', NULL, 36341, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, order_status, reject_reason, held_amount, refund_reason, refund_response, refund_requested_at, refund_decision_at, balance_released_at, confirmed_at, delivery_time, received_at) VALUES (4, (SELECT currval('store_store_id_seq')), 45368, '63885 Becky Via Apt. 166, Lake Ivanchester, OR 02165', 'waiting_approval', NULL, 45368, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, order_status, reject_reason, held_amount, refund_reason, refund_response, refund_requested_at, refund_decision_at, balance_released_at, confirmed_at, delivery_time, received_at) VALUES (5, (SELECT currval('store_store_id_seq')), 15081, '8036 Robert Walk, Nelsonchester, MI 27360', 'refund_requested', NULL, 15081, 'Into local two decide long me age only form several top.', NULL, '2025-09-26 08:11:27', NULL, NULL, '2025-09-26 05:42:27', NULL, NULL);
INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, order_status, reject_reason, held_amount, refund_reason, refund_response, refund_requested_at, refund_decision_at, balance_released_at, confirmed_at, delivery_time, received_at) VALUES (5, (SELECT currval('store_store_id_seq')), 20676, '709 Wolf Square, East Kellymouth, MI 72074', 'approved', NULL, 20676, NULL, NULL, NULL, NULL, NULL, '2025-08-01 04:44:12', NULL, NULL);
INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, order_status, reject_reason, held_amount, refund_reason, refund_response, refund_requested_at, refund_decision_at, balance_released_at, confirmed_at, delivery_time, received_at) VALUES (6, (SELECT currval('store_store_id_seq')), 43680, '16539 Fuentes Rest, Port Jesusport, IA 56679', 'refund_requested', NULL, 43680, 'Direction strategy president tell rich natural rich spend visit or.', NULL, '2025-09-06 03:48:35', NULL, NULL, '2025-09-06 00:56:35', NULL, NULL);
INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, order_status, reject_reason, held_amount, refund_reason, refund_response, refund_requested_at, refund_decision_at, balance_released_at, confirmed_at, delivery_time, received_at) VALUES (6, (SELECT currval('store_store_id_seq')), 13629, '0055 Kelly Neck Suite 987, Laneville, CO 82244', 'refund_requested', NULL, 13629, 'Before research commercial five point significant write become later.', NULL, '2025-07-31 07:55:54', NULL, NULL, '2025-07-31 05:41:54', NULL, NULL);
INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, order_status, reject_reason, held_amount, refund_reason, refund_response, refund_requested_at, refund_decision_at, balance_released_at, confirmed_at, delivery_time, received_at) VALUES (7, (SELECT currval('store_store_id_seq')), 40289, '5504 Ethan Points Apt. 664, West Jameston, MO 63231', 'on_delivery', NULL, 40289, NULL, NULL, NULL, NULL, NULL, '2025-07-03 22:50:54', '2025-07-04 00:21:54', NULL);
INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, order_status, reject_reason, held_amount, refund_reason, refund_response, refund_requested_at, refund_decision_at, balance_released_at, confirmed_at, delivery_time, received_at) VALUES (7, (SELECT currval('store_store_id_seq')), 7913, '0277 Christine Flat Apt. 169, West Karenborough, MS 71944', 'waiting_approval', NULL, 7913, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, order_status, reject_reason, held_amount, refund_reason, refund_response, refund_requested_at, refund_decision_at, balance_released_at, confirmed_at, delivery_time, received_at) VALUES (8, (SELECT currval('store_store_id_seq')), 27496, '65405 Jackson Land, Hartview, FM 89983', 'on_delivery', NULL, 27496, NULL, NULL, NULL, NULL, NULL, '2025-08-01 10:56:27', '2025-08-01 13:14:27', NULL);
INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, order_status, reject_reason, held_amount, refund_reason, refund_response, refund_requested_at, refund_decision_at, balance_released_at, confirmed_at, delivery_time, received_at) VALUES (8, (SELECT currval('store_store_id_seq')), 36139, '49579 Young Oval Suite 055, Joshuamouth, AS 79415', 'waiting_approval', NULL, 36139, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 2, 18140, 36280);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 1, 34001, 34001);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 1, 2033, 2033);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 3, 27642, 82926);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 3, 27705, 83115);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 2, 24482, 48964);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 2, 35877, 71754);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 1, 16397, 16397);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 3, 44086, 132258);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 1, 27246, 27246);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 2, 26222, 52444);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 2, 41461, 82922);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 3, 6526, 19578);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 3, 44919, 134757);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 3, 38954, 116862);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 3, 12239, 36717);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 1, 31824, 31824);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 1, 21984, 21984);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 3, 33312, 99936);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 3, 2851, 8553);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 3, 30386, 91158);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 3, 19186, 57558);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 3, 36348, 109044);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 3, 36385, 109155);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 2, 23118, 46236);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 2, 3256, 6512);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 2, 1998, 3996);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 2, 22969, 45938);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 2, 4645, 9290);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 1, 20446, 20446);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 3, 32891, 98673);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 2, 20137, 40274);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 3, 9796, 29388);
INSERT INTO order_items (order_id, product_id, quantity, price_at_order, subtotal) VALUES ((SELECT currval('orders_order_id_seq')), (SELECT currval('product_product_id_seq')), 3, 27466, 82398);

-- Sync sequences to max(id)+1
SELECT setval('users_user_id_seq', COALESCE((SELECT MAX(user_id) FROM users), 0) + 1, false);
SELECT setval('store_store_id_seq', COALESCE((SELECT MAX(store_id) FROM store), 0) + 1, false);
SELECT setval('category_category_id_seq', COALESCE((SELECT MAX(category_id) FROM category), 0) + 1, false);
SELECT setval('product_product_id_seq', COALESCE((SELECT MAX(product_id) FROM product), 0) + 1, false);
SELECT setval('cart_item_cart_item_id_seq', COALESCE((SELECT MAX(cart_item_id) FROM cart_item), 0) + 1, false);
SELECT setval('orders_order_id_seq', COALESCE((SELECT MAX(order_id) FROM orders), 0) + 1, false);
SELECT setval('order_items_order_item_id_seq', COALESCE((SELECT MAX(order_item_id) FROM order_items), 0) + 1, false);
