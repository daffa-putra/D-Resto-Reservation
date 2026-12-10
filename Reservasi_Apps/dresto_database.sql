--
-- PostgreSQL database dump
--

\restrict y0DT6HsN3JTi2FVxek4GwG5mab3ptlySz3wGZkc1dxySgUueh37mFJXluCLciqf

-- Dumped from database version 18.4 (Postgres.app)
-- Dumped by pg_dump version 18.4 (Postgres.app)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: areas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.areas (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    display_order integer DEFAULT 0 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    photo_path character varying(255)
);


--
-- Name: areas_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.areas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: areas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.areas_id_seq OWNED BY public.areas.id;


--
-- Name: categories; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.categories (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    display_order integer DEFAULT 0 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: categories_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: categories_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.categories_id_seq OWNED BY public.categories.id;


--
-- Name: menus; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.menus (
    id bigint NOT NULL,
    category_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    price numeric(10,2) NOT NULL,
    photo_path character varying(255),
    is_available boolean DEFAULT true NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: menus_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.menus_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: menus_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.menus_id_seq OWNED BY public.menus.id;


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.migrations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;


--
-- Name: package_addons; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.package_addons (
    id bigint NOT NULL,
    package_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    price numeric(10,2) NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: package_addons_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.package_addons_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: package_addons_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.package_addons_id_seq OWNED BY public.package_addons.id;


--
-- Name: packages; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.packages (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    price numeric(10,2) NOT NULL,
    cover_path character varying(255),
    min_guests integer DEFAULT 2 NOT NULL,
    max_guests integer DEFAULT 10 NOT NULL,
    inclusions text,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    pricing_policy character varying(20) DEFAULT 'included'::character varying NOT NULL,
    extra_guest_price numeric(10,2),
    setup_fee numeric(10,2)
);


--
-- Name: packages_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.packages_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: packages_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.packages_id_seq OWNED BY public.packages.id;


--
-- Name: password_reset_tokens; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.password_reset_tokens (
    email character varying(255) NOT NULL,
    token character varying(255) NOT NULL,
    created_at timestamp(0) without time zone
);


--
-- Name: reservation_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.reservation_items (
    id bigint NOT NULL,
    reservation_id bigint NOT NULL,
    menu_id bigint,
    menu_name_snapshot character varying(255) NOT NULL,
    unit_price_snapshot numeric(10,2) NOT NULL,
    quantity integer NOT NULL,
    subtotal numeric(10,2) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: reservation_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.reservation_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: reservation_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.reservation_items_id_seq OWNED BY public.reservation_items.id;


--
-- Name: reservation_table_allocations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.reservation_table_allocations (
    id bigint NOT NULL,
    reservation_id bigint NOT NULL,
    restaurant_table_id bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: reservation_table_allocations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.reservation_table_allocations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: reservation_table_allocations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.reservation_table_allocations_id_seq OWNED BY public.reservation_table_allocations.id;


--
-- Name: reservations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.reservations (
    id bigint NOT NULL,
    reservation_code character varying(8) NOT NULL,
    customer_name character varying(255) NOT NULL,
    customer_phone character varying(255) NOT NULL,
    customer_email character varying(255),
    guest_count integer NOT NULL,
    reservation_date date NOT NULL,
    start_at timestamp(0) without time zone NOT NULL,
    end_at timestamp(0) without time zone NOT NULL,
    restaurant_table_id bigint,
    package_id bigint,
    special_request text,
    reservation_status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    payment_method character varying(255),
    payment_status character varying(255) DEFAULT 'unpaid'::character varying NOT NULL,
    subtotal numeric(10,2) DEFAULT '0'::numeric NOT NULL,
    total_amount numeric(10,2) DEFAULT '0'::numeric NOT NULL,
    package_snapshot json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    idempotency_key character varying(64),
    payment_reference character varying(100),
    paid_at timestamp(0) without time zone,
    booking_type character varying(20) DEFAULT 'standard'::character varying NOT NULL,
    preferred_area_id bigint,
    occasion character varying(80),
    seating_notes text,
    arrangement_status character varying(30),
    admin_notes text,
    quoted_total numeric(10,2),
    is_estimate boolean DEFAULT false NOT NULL
);


--
-- Name: reservations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.reservations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: reservations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.reservations_id_seq OWNED BY public.reservations.id;


--
-- Name: restaurant_tables; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.restaurant_tables (
    id bigint NOT NULL,
    table_number character varying(255) NOT NULL,
    area_id bigint NOT NULL,
    capacity integer NOT NULL,
    shape character varying(255) DEFAULT 'square'::character varying NOT NULL,
    x_pos integer DEFAULT 0 NOT NULL,
    y_pos integer DEFAULT 0 NOT NULL,
    orientation character varying(255),
    operational_status character varying(255) DEFAULT 'available'::character varying NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: restaurant_tables_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.restaurant_tables_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: restaurant_tables_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.restaurant_tables_id_seq OWNED BY public.restaurant_tables.id;


--
-- Name: reviews; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.reviews (
    id bigint NOT NULL,
    reservation_id bigint NOT NULL,
    rating smallint NOT NULL,
    comment text,
    is_approved boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: reviews_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.reviews_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: reviews_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.reviews_id_seq OWNED BY public.reviews.id;


--
-- Name: sessions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sessions (
    id character varying(255) NOT NULL,
    user_id bigint,
    ip_address character varying(45),
    user_agent text,
    payload text NOT NULL,
    last_activity integer NOT NULL
);


--
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    email character varying(255) NOT NULL,
    email_verified_at timestamp(0) without time zone,
    password character varying(255) NOT NULL,
    role character varying(255) DEFAULT 'admin'::character varying NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    remember_token character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;


--
-- Name: areas id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.areas ALTER COLUMN id SET DEFAULT nextval('public.areas_id_seq'::regclass);


--
-- Name: categories id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.categories ALTER COLUMN id SET DEFAULT nextval('public.categories_id_seq'::regclass);


--
-- Name: menus id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menus ALTER COLUMN id SET DEFAULT nextval('public.menus_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Name: package_addons id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.package_addons ALTER COLUMN id SET DEFAULT nextval('public.package_addons_id_seq'::regclass);


--
-- Name: packages id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.packages ALTER COLUMN id SET DEFAULT nextval('public.packages_id_seq'::regclass);


--
-- Name: reservation_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservation_items ALTER COLUMN id SET DEFAULT nextval('public.reservation_items_id_seq'::regclass);


--
-- Name: reservation_table_allocations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservation_table_allocations ALTER COLUMN id SET DEFAULT nextval('public.reservation_table_allocations_id_seq'::regclass);


--
-- Name: reservations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservations ALTER COLUMN id SET DEFAULT nextval('public.reservations_id_seq'::regclass);


--
-- Name: restaurant_tables id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.restaurant_tables ALTER COLUMN id SET DEFAULT nextval('public.restaurant_tables_id_seq'::regclass);


--
-- Name: reviews id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reviews ALTER COLUMN id SET DEFAULT nextval('public.reviews_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Data for Name: areas; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.areas (id, name, description, display_order, is_active, created_at, updated_at, photo_path) FROM stdin;
1	Indoor	Main air-conditioned dining hall.	1	t	2026-11-12 00:20:53	2026-11-12 02:02:38	areas/indoor.jpg
2	Outdoor	Open-air garden seating.	2	t	2026-11-12 00:20:53	2026-11-12 02:02:38	areas/outdoor.jpg
3	VIP	Private premium rooms.	3	t	2026-11-12 00:20:53	2026-11-12 02:02:38	areas/vip.jpg
\.


--
-- Data for Name: categories; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.categories (id, name, description, display_order, is_active, created_at, updated_at) FROM stdin;
1	Main Course	Signature hearty dishes.	1	t	2026-11-12 00:20:53	2026-11-12 00:20:53
2	Pasta	Italian pasta selections.	2	t	2026-11-12 00:20:53	2026-11-12 00:20:53
3	Salad	Fresh salads.	3	t	2026-11-12 00:20:53	2026-11-12 00:20:53
4	Dessert	Sweet endings.	4	t	2026-11-12 00:20:53	2026-11-12 00:20:53
5	Beverages	Drinks and coffees.	5	t	2026-11-12 00:20:53	2026-11-12 00:20:53
6	Appetizers	Small plates to start.	0	t	2026-11-12 02:02:38	2026-11-12 02:02:38
\.


--
-- Data for Name: menus; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.menus (id, category_id, name, description, price, photo_path, is_available, is_active, created_at, updated_at) FROM stdin;
1	1	Nasi Goreng	Malay-style fried rice with prawn and fried egg.	22.00	menus/nasi-goreng.jpg	t	t	2026-11-12 00:20:53	2026-11-12 00:40:44
2	1	Nasi Lemak	Coconut rice with sambal, anchovies, egg.	18.00	menus/nasi-lemak.jpg	t	t	2026-11-12 00:20:53	2026-11-12 00:40:44
3	1	Chicken Teriyaki	Grilled chicken glazed in teriyaki sauce.	28.00	menus/chicken-teriyaki.jpg	t	t	2026-11-12 00:20:53	2026-11-12 00:40:44
4	1	Grilled Salmon	Grilled salmon fillet with herbs.	48.00	menus/grilled-salmon.jpg	t	t	2026-11-12 00:20:53	2026-11-12 00:40:44
5	1	Ribeye Steak	Premium ribeye, medium cooked.	68.00	menus/ribeye-steak.jpg	t	t	2026-11-12 00:20:53	2026-11-12 00:40:44
6	2	Spaghetti Carbonara	Creamy carbonara with beef bacon.	32.00	menus/spaghetti-carbonara.jpg	t	t	2026-11-12 00:20:53	2026-11-12 00:40:44
7	2	Spaghetti Bolognese	Classic beef bolognese.	30.00	menus/spaghetti-bolognese.jpg	t	t	2026-11-12 00:20:53	2026-11-12 00:40:44
8	2	Truffle Pasta	Truffle cream pasta.	36.00	menus/truffle-pasta.jpg	t	t	2026-11-12 00:20:53	2026-11-12 00:40:44
9	3	Caesar Salad	Romaine, parmesan, caesar dressing.	24.00	menus/caesar-salad.jpg	t	t	2026-11-12 00:20:53	2026-11-12 00:40:44
10	4	Chocolate Lava Cake	Warm chocolate cake with molten core.	18.00	menus/chocolate-lava-cake.jpg	t	t	2026-11-12 00:20:53	2026-11-12 00:40:44
11	4	Tiramisu	Classic Italian tiramisu.	20.00	menus/tiramisu.jpg	t	t	2026-11-12 00:20:53	2026-11-12 00:40:44
12	5	Fresh Orange Juice	Freshly squeezed orange juice.	12.00	menus/fresh-orange-juice.jpg	t	t	2026-11-12 00:20:53	2026-11-12 00:40:44
13	5	Iced Latte	Chilled espresso with milk.	14.00	menus/iced-latte.jpg	t	t	2026-11-12 00:20:53	2026-11-12 00:40:44
14	1	Nasi Kerabu	Blue butterfly-pea rice with herbs and grilled chicken.	20.00	\N	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
15	1	Ayam Percik	Grilled chicken in spiced percik coconut gravy.	30.00	menus/ayam-percik.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
16	1	Lamb Chop	Grilled lamb chops with rosemary jus.	58.00	menus/lamb-chop.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
17	1	Fish and Chips	Crispy battered fish with fries and tartar.	32.00	menus/fish-and-chips.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
18	1	Butter Chicken Rice	Creamy butter chicken served with rice.	26.00	menus/butter-chicken-rice.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
19	2	Aglio Olio	Garlic, olive oil and chilli flakes spaghetti.	28.00	menus/aglio-olio.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
20	2	Seafood Marinara	Prawn and squid tomato marinara pasta.	42.00	menus/seafood-marinara.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
21	2	Creamy Mushroom Pasta	Mushroom cream sauce pasta.	34.00	menus/creamy-mushroom-pasta.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
22	6	Mushroom Soup	Creamy mushroom soup with croutons.	16.00	menus/mushroom-soup.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
23	6	Garlic Bread	Toasted garlic butter bread.	12.00	menus/garlic-bread.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
24	6	Chicken Wings	Fried chicken wings with herbs.	22.00	menus/chicken-wings.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
25	6	Calamari Rings	Crispy calamari with dipping sauce.	26.00	menus/calamari-rings.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
26	6	Bruschetta	Italian bruschetta with fresh tomatoes.	18.00	menus/bruschetta.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
27	6	Spring Rolls	Fried spring rolls with sweet chilli.	14.00	menus/spring-rolls.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
28	3	Greek Salad	Mediterranean salad with feta and olives.	26.00	menus/greek-salad.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
29	3	Garden Salad	Fresh garden salad with croutons.	22.00	menus/garden-salad.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
30	4	Cheesecake	Cherry cheesecake slice.	22.00	menus/cheesecake.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
31	4	Crème Brûlée	Vanilla custard with caramelised sugar.	24.00	menus/creme-brulee.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
32	4	Brownies with Ice Cream	Fudge brownie with vanilla ice cream.	20.00	menus/brownies-ice-cream.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
33	4	Fruit Platter	Sliced seasonal fruits on tray.	25.00	menus/fruit-platter.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
34	5	Cappuccino	Classic cappuccino with foam.	13.00	menus/cappuccino.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
35	5	Matcha Latte	Ceremonial matcha with milk.	15.00	menus/matcha-latte.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
36	5	Lemon Tea	Iced tea with lemon slices.	10.00	menus/lemon-tea.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
37	5	Fresh Watermelon Juice	Freshly pressed watermelon juice.	13.00	menus/watermelon-juice.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
38	5	Mango Smoothie	Thick mango smoothie.	15.00	menus/mango-smoothie.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
39	5	Hot Chocolate	Smooth hot chocolate in cup.	14.00	menus/hot-chocolate.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
40	5	Mineral Water	Chilled mineral water.	5.00	menus/mineral-water.jpg	t	t	2026-11-12 02:02:38	2026-11-12 02:02:38
\.


--
-- Data for Name: migrations; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.migrations (id, migration, batch) FROM stdin;
1	0001_01_01_000000_create_users_table	1
2	2026_01_01_000001_create_areas_table	1
3	2026_01_01_000002_create_categories_table	1
4	2026_01_01_000003_create_menus_table	1
5	2026_01_01_000004_create_packages_table	1
6	2026_01_01_000005_create_package_addons_table	1
7	2026_01_01_000006_create_restaurant_tables_table	1
8	2026_01_01_000007_create_reservations_table	1
9	2026_01_01_000008_create_reservation_items_table	1
10	2026_01_01_000009_create_reviews_table	1
11	2026_02_01_000001_add_idempotency_key_to_reservations	2
12	2026_03_01_000001_add_payment_audit_to_reservations	3
13	2026_04_01_000001_add_group_booking_to_reservations	4
14	2026_04_01_000002_add_pricing_policy_to_packages	4
15	2026_04_01_000003_areas_photo_and_allocations	4
\.


--
-- Data for Name: package_addons; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.package_addons (id, package_id, name, description, price, is_active, created_at, updated_at) FROM stdin;
1	1	Flower Bouquet	Fresh roses.	49.00	t	2026-11-12 00:20:53	2026-11-12 00:20:53
2	1	Photo Service	30-min photo session.	99.00	t	2026-11-12 00:20:53	2026-11-12 00:20:53
3	2	Extra Cake	Additional 1kg cake.	89.00	t	2026-11-12 00:20:53	2026-11-12 00:20:53
4	2	Balloon Setup	Themed balloon decoration.	59.00	t	2026-11-12 02:02:38	2026-11-12 02:02:38
5	4	Flower Bouquet	Fresh roses.	49.00	t	2026-11-12 02:02:38	2026-11-12 02:02:38
6	4	Live Violin (30 min)	Tableside violin performance.	149.00	t	2026-11-12 02:02:38	2026-11-12 02:02:38
7	5	Graduation Cake	Custom graduation cake.	99.00	t	2026-11-12 02:02:38	2026-11-12 02:02:38
8	5	Photo Booth	Themed photo booth setup.	129.00	t	2026-11-12 02:02:38	2026-11-12 02:02:38
9	6	Projector Rental	Projector and screen.	80.00	t	2026-11-12 02:02:38	2026-11-12 02:02:38
10	6	Printed Name Cards	Per-guest name cards.	2.00	t	2026-11-12 02:02:38	2026-11-12 02:02:38
11	7	Coffee Break	Extra coffee and snacks.	8.00	t	2026-11-12 02:02:38	2026-11-12 02:02:38
12	7	Extra Room Hour	Extend private room usage.	50.00	t	2026-11-12 02:02:38	2026-11-12 02:02:38
13	8	Floral Ring Box	Decorated ring presentation.	79.00	t	2026-11-12 02:02:38	2026-11-12 02:02:38
14	8	Photographer (2h)	Professional event photographer.	249.00	t	2026-11-12 02:02:38	2026-11-12 02:02:38
15	9	3-Tier Wedding Cake	Custom wedding cake.	399.00	t	2026-11-12 02:02:38	2026-11-12 02:02:38
16	9	Live Band	Evening live band.	599.00	t	2026-11-12 02:02:38	2026-11-12 02:02:38
17	10	Themed Decor	Full venue theming.	119.00	t	2026-11-12 02:02:38	2026-11-12 02:02:38
18	10	Cupcake Tower	Decorative cupcake tower.	89.00	t	2026-11-12 02:02:38	2026-11-12 02:02:38
19	11	Karaoke Setup	Evening karaoke system.	99.00	t	2026-11-12 02:02:38	2026-11-12 02:02:38
20	12	Sommelier Service	Dedicated drink pairing.	149.00	t	2026-11-12 02:02:38	2026-11-12 02:02:38
21	12	Private Chef	Tableside chef experience.	299.00	t	2026-11-12 02:02:38	2026-11-12 02:02:38
\.


--
-- Data for Name: packages; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.packages (id, name, description, price, cover_path, min_guests, max_guests, inclusions, is_active, created_at, updated_at, pricing_policy, extra_guest_price, setup_fee) FROM stdin;
1	Romantic Dinner	Candlelight dinner for two with dessert.	149.00	packages/romantic-dinner.jpg	2	2	2x main course, 2x dessert, 2x drinks, candle setup	t	2026-11-12 00:20:53	2026-11-12 00:40:44	included	\N	\N
3	Family Gathering	Sharing platters for families.	249.00	packages/family-gathering.jpg	4	12	Sharing platters, 6x drinks, kids dessert	t	2026-11-12 00:20:53	2026-11-12 00:40:44	included	\N	\N
4	Anniversary Dinner	Intimate anniversary dinner for two.	179.00	packages/anniversary-dinner.jpg	2	2	2x main course, 2x dessert, 2x drinks, anniversary card	t	2026-11-12 02:02:38	2026-11-12 02:02:38	included	\N	\N
5	Graduation Celebration	Celebrate graduation with friends and family.	349.00	packages/graduation-celebration.jpg	10	30	Buffet mains, graduation cake, 10x drinks	t	2026-11-12 02:02:38	2026-11-12 02:02:38	per_guest	12.00	\N
6	Corporate Dinner	Formal dining for company events.	899.00	packages/corporate-dinner.jpg	15	50	Set dinner, 15x drinks, event coordinator	t	2026-11-12 02:02:38	2026-11-12 02:02:38	flat_setup	\N	150.00
7	Business Meeting Lunch	Quiet working lunch for small teams.	199.00	packages/business-lunch.jpg	4	12	Set lunch, coffee break, meeting setup	t	2026-11-12 02:02:38	2026-11-12 02:02:38	included	\N	\N
8	Engagement Celebration	A memorable engagement dinner.	399.00	packages/engagement-celebration.jpg	2	10	Set dinner, floral table, sparkling toast	t	2026-11-12 02:02:38	2026-11-12 02:02:38	flat_setup	\N	99.00
9	Wedding Reception	Grand wedding banquet; custom quotation by our team.	2999.00	packages/wedding-reception.jpg	30	100	Banquet dinner, bridal table, basic decor	t	2026-11-12 02:02:38	2026-11-12 02:02:38	quotation	\N	\N
10	Baby Shower	Sweet celebration for the little one.	279.00	packages/baby-shower.jpg	8	25	High-tea set, themed cake, 8x drinks	t	2026-11-12 02:02:38	2026-11-12 02:02:38	per_guest	10.00	\N
11	Reunion Dinner	Reconnect over a hearty shared dinner.	329.00	packages/reunion-dinner.jpg	6	20	Sharing platters, reunion cake, 6x drinks	t	2026-11-12 02:02:38	2026-11-12 02:02:38	included	\N	\N
12	Private VIP Dining	Exclusive private-room dining experience.	499.00	packages/private-vip-dining.jpg	2	6	Chef specials, premium drinks, private room	t	2026-11-12 02:02:38	2026-11-12 02:02:38	included	\N	\N
2	Birthday Celebration	Party setup for up to 10 guests.	299.00	packages/birthday-celebration.jpg	4	10	Birthday cake, decorations, 10x drinks	t	2026-11-12 00:20:53	2026-11-12 02:06:27	per_guest	25.00	\N
\.


--
-- Data for Name: password_reset_tokens; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.password_reset_tokens (email, token, created_at) FROM stdin;
\.


--
-- Data for Name: reservation_items; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.reservation_items (id, reservation_id, menu_id, menu_name_snapshot, unit_price_snapshot, quantity, subtotal, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: reservation_table_allocations; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.reservation_table_allocations (id, reservation_id, restaurant_table_id, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: reservations; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.reservations (id, reservation_code, customer_name, customer_phone, customer_email, guest_count, reservation_date, start_at, end_at, restaurant_table_id, package_id, special_request, reservation_status, payment_method, payment_status, subtotal, total_amount, package_snapshot, created_at, updated_at, idempotency_key, payment_reference, paid_at, booking_type, preferred_area_id, occasion, seating_notes, arrangement_status, admin_notes, quoted_total, is_estimate) FROM stdin;
7	KNVBPGTL	Daffa Putra	6011287483	daffaptralhafizh@gmail.com	2	2026-11-22	2026-11-22 12:00:00	2026-11-22 14:00:00	2	1	\N	completed	pay_at_restaurant	paid	149.00	149.00	{"id":1,"name":"Romantic Dinner","price":149,"addons":[]}	2026-11-21 00:15:48	2026-11-21 00:24:20	8d6a91c1-d5b0-4124-9fb4-0ec493ed8460	\N	2026-11-21 00:24:20	standard	\N	\N	\N	\N	\N	\N	f
8	TTXDQ44C	Daffa Putra	6011287483	daffaptralhafizh@gmail.com	2	2026-11-22	2026-11-22 14:00:00	2026-11-22 16:00:00	1	1	\N	pending	pay_at_restaurant	unpaid	149.00	149.00	{"id":1,"name":"Romantic Dinner","price":149,"addons":[]}	2026-11-21 02:41:17	2026-11-21 02:41:17	b075693f-26b0-4473-973f-e9aa5b24c907	\N	\N	standard	\N	\N	\N	\N	\N	\N	f
\.


--
-- Data for Name: restaurant_tables; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.restaurant_tables (id, table_number, area_id, capacity, shape, x_pos, y_pos, orientation, operational_status, is_active, created_at, updated_at) FROM stdin;
1	T1	1	2	square	60	60	\N	available	t	2026-11-12 00:20:53	2026-11-20 04:32:28
2	T2	1	2	square	180	60	\N	available	t	2026-11-12 00:20:53	2026-11-20 04:32:28
3	T3	1	4	square	300	60	\N	available	t	2026-11-12 00:20:53	2026-11-20 04:32:28
4	T4	1	4	square	60	180	\N	available	t	2026-11-12 00:20:53	2026-11-20 04:32:28
5	T5	1	6	square	180	180	\N	available	t	2026-11-12 00:20:53	2026-11-20 04:32:28
6	T6	1	8	square	300	180	\N	available	t	2026-11-12 00:20:53	2026-11-20 04:32:28
7	T7	2	2	square	60	320	\N	available	t	2026-11-12 00:20:53	2026-11-20 04:32:28
8	T8	2	4	square	180	320	\N	available	t	2026-11-12 00:20:53	2026-11-20 04:32:28
9	T9	2	6	square	300	320	\N	available	t	2026-11-12 00:20:53	2026-11-20 04:32:28
10	V1	3	4	square	480	60	\N	available	t	2026-11-12 00:20:53	2026-11-20 04:32:28
11	V2	3	6	square	480	180	\N	available	t	2026-11-12 00:20:53	2026-11-20 04:32:28
12	V3	3	10	square	480	320	\N	available	t	2026-11-12 00:20:53	2026-11-20 04:32:28
13	V4	3	20	square	630	190	\N	available	t	2026-11-12 01:42:06	2026-11-20 04:32:28
\.


--
-- Data for Name: reviews; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.reviews (id, reservation_id, rating, comment, is_approved, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: sessions; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.sessions (id, user_id, ip_address, user_agent, payload, last_activity) FROM stdin;
OX7zX2nKUCCixnhwvohVoCLWAqtOq69cfvc82EoU	\N	127.0.0.1	curl/8.7.1	YTozOntzOjY6Il90b2tlbiI7czo0MDoiYkpHd3llc2p4V2dxa2paT2tOb2EzQ1k0NEVQSnJYcGNHdlpVQTNIYSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MzM6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMS9hZG1pbi9sb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=	1795191999
gueG2kDKmqKMf3wnYWuofz48CwwJm8uBDN1iZPCw	1	127.0.0.1	Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/159.0.8154.6 Safari/537.36	YTo0OntzOjY6Il90b2tlbiI7czo0MDoiNGd0cWtSWWY5R21qYkwxVW5ScTNpdVdJdXVMaGxQR1A0SmdjYUdQSSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6Mzc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMS9hZG1pbi9kYXNoYm9hcmQiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO30=	1795192015
szSbL1zQ1Qxr0HWHtNKsC2ZKDYGxV9M59t4DcuPu	1	127.0.0.1	Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36	YTo0OntzOjY6Il90b2tlbiI7czo0MDoicWN0UDZrNmR3NkxNSkt6S1ZwR2NjVlZmczJIR2hNYk1nWVBzZGk0NyI7czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTtzOjk6Il9wcmV2aW91cyI7YToxOntzOjM6InVybCI7czo0MDoiaHR0cDovLzEyNy4wLjAuMTo4MDAxL2FkbWluL3Jlc2VydmF0aW9ucyI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=	1795205093
\.


--
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.users (id, name, email, email_verified_at, password, role, is_active, remember_token, created_at, updated_at) FROM stdin;
1	D'RESTO Admin	admin@dresto.local	2026-11-12 02:02:38	$2y$12$tJJJQuaRkw9aWDMvFKB/8O2T0rlKr1Gaz0./GuTsrmt.ArpgqqAEy	admin	t	KKx9EK0iMqNAcDU7651mT12OZARVMsFa5gFdOaJiXbsmVBIYjRI407H5rRbH	2026-11-12 00:20:53	2026-11-12 02:02:38
\.


--
-- Name: areas_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.areas_id_seq', 3, true);


--
-- Name: categories_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.categories_id_seq', 6, true);


--
-- Name: menus_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.menus_id_seq', 40, true);


--
-- Name: migrations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.migrations_id_seq', 15, true);


--
-- Name: package_addons_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.package_addons_id_seq', 21, true);


--
-- Name: packages_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.packages_id_seq', 12, true);


--
-- Name: reservation_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.reservation_items_id_seq', 1, true);


--
-- Name: reservation_table_allocations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.reservation_table_allocations_id_seq', 2, true);


--
-- Name: reservations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.reservations_id_seq', 8, true);


--
-- Name: restaurant_tables_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.restaurant_tables_id_seq', 13, true);


--
-- Name: reviews_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.reviews_id_seq', 1, true);


--
-- Name: users_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.users_id_seq', 1, true);


--
-- Name: reservation_table_allocations alloc_reservation_table_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservation_table_allocations
    ADD CONSTRAINT alloc_reservation_table_unique UNIQUE (reservation_id, restaurant_table_id);


--
-- Name: areas areas_name_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.areas
    ADD CONSTRAINT areas_name_unique UNIQUE (name);


--
-- Name: areas areas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.areas
    ADD CONSTRAINT areas_pkey PRIMARY KEY (id);


--
-- Name: categories categories_name_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_name_unique UNIQUE (name);


--
-- Name: categories categories_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_pkey PRIMARY KEY (id);


--
-- Name: menus menus_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menus
    ADD CONSTRAINT menus_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: package_addons package_addons_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.package_addons
    ADD CONSTRAINT package_addons_pkey PRIMARY KEY (id);


--
-- Name: packages packages_name_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.packages
    ADD CONSTRAINT packages_name_unique UNIQUE (name);


--
-- Name: packages packages_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.packages
    ADD CONSTRAINT packages_pkey PRIMARY KEY (id);


--
-- Name: password_reset_tokens password_reset_tokens_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.password_reset_tokens
    ADD CONSTRAINT password_reset_tokens_pkey PRIMARY KEY (email);


--
-- Name: reservation_items reservation_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservation_items
    ADD CONSTRAINT reservation_items_pkey PRIMARY KEY (id);


--
-- Name: reservation_table_allocations reservation_table_allocations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservation_table_allocations
    ADD CONSTRAINT reservation_table_allocations_pkey PRIMARY KEY (id);


--
-- Name: reservations reservations_idempotency_key_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_idempotency_key_unique UNIQUE (idempotency_key);


--
-- Name: reservations reservations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_pkey PRIMARY KEY (id);


--
-- Name: reservations reservations_reservation_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_reservation_code_unique UNIQUE (reservation_code);


--
-- Name: restaurant_tables restaurant_tables_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.restaurant_tables
    ADD CONSTRAINT restaurant_tables_pkey PRIMARY KEY (id);


--
-- Name: restaurant_tables restaurant_tables_table_number_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.restaurant_tables
    ADD CONSTRAINT restaurant_tables_table_number_unique UNIQUE (table_number);


--
-- Name: reviews reviews_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reviews
    ADD CONSTRAINT reviews_pkey PRIMARY KEY (id);


--
-- Name: reviews reviews_reservation_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reviews
    ADD CONSTRAINT reviews_reservation_id_unique UNIQUE (reservation_id);


--
-- Name: sessions sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_pkey PRIMARY KEY (id);


--
-- Name: users users_email_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_unique UNIQUE (email);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: areas_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX areas_is_active_index ON public.areas USING btree (is_active);


--
-- Name: categories_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX categories_is_active_index ON public.categories USING btree (is_active);


--
-- Name: menus_category_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX menus_category_id_index ON public.menus USING btree (category_id);


--
-- Name: menus_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX menus_is_active_index ON public.menus USING btree (is_active);


--
-- Name: menus_is_available_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX menus_is_available_index ON public.menus USING btree (is_available);


--
-- Name: package_addons_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX package_addons_is_active_index ON public.package_addons USING btree (is_active);


--
-- Name: package_addons_package_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX package_addons_package_id_index ON public.package_addons USING btree (package_id);


--
-- Name: packages_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX packages_is_active_index ON public.packages USING btree (is_active);


--
-- Name: reservation_items_reservation_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reservation_items_reservation_id_index ON public.reservation_items USING btree (reservation_id);


--
-- Name: reservation_table_allocations_restaurant_table_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reservation_table_allocations_restaurant_table_id_index ON public.reservation_table_allocations USING btree (restaurant_table_id);


--
-- Name: reservations_payment_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reservations_payment_status_index ON public.reservations USING btree (payment_status);


--
-- Name: reservations_reservation_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reservations_reservation_date_index ON public.reservations USING btree (reservation_date);


--
-- Name: reservations_reservation_date_restaurant_table_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reservations_reservation_date_restaurant_table_id_index ON public.reservations USING btree (reservation_date, restaurant_table_id);


--
-- Name: reservations_reservation_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reservations_reservation_status_index ON public.reservations USING btree (reservation_status);


--
-- Name: reservations_restaurant_table_id_reservation_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reservations_restaurant_table_id_reservation_status_index ON public.reservations USING btree (restaurant_table_id, reservation_status);


--
-- Name: reservations_start_at_end_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reservations_start_at_end_at_index ON public.reservations USING btree (start_at, end_at);


--
-- Name: restaurant_tables_area_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX restaurant_tables_area_id_index ON public.restaurant_tables USING btree (area_id);


--
-- Name: restaurant_tables_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX restaurant_tables_is_active_index ON public.restaurant_tables USING btree (is_active);


--
-- Name: restaurant_tables_operational_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX restaurant_tables_operational_status_index ON public.restaurant_tables USING btree (operational_status);


--
-- Name: reviews_is_approved_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reviews_is_approved_index ON public.reviews USING btree (is_approved);


--
-- Name: sessions_last_activity_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity);


--
-- Name: sessions_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id);


--
-- Name: users_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX users_is_active_index ON public.users USING btree (is_active);


--
-- Name: users_role_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX users_role_index ON public.users USING btree (role);


--
-- Name: menus menus_category_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menus
    ADD CONSTRAINT menus_category_id_foreign FOREIGN KEY (category_id) REFERENCES public.categories(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: package_addons package_addons_package_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.package_addons
    ADD CONSTRAINT package_addons_package_id_foreign FOREIGN KEY (package_id) REFERENCES public.packages(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: reservation_items reservation_items_menu_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservation_items
    ADD CONSTRAINT reservation_items_menu_id_foreign FOREIGN KEY (menu_id) REFERENCES public.menus(id) ON UPDATE CASCADE ON DELETE SET NULL;


--
-- Name: reservation_items reservation_items_reservation_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservation_items
    ADD CONSTRAINT reservation_items_reservation_id_foreign FOREIGN KEY (reservation_id) REFERENCES public.reservations(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: reservation_table_allocations reservation_table_allocations_reservation_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservation_table_allocations
    ADD CONSTRAINT reservation_table_allocations_reservation_id_foreign FOREIGN KEY (reservation_id) REFERENCES public.reservations(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: reservation_table_allocations reservation_table_allocations_restaurant_table_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservation_table_allocations
    ADD CONSTRAINT reservation_table_allocations_restaurant_table_id_foreign FOREIGN KEY (restaurant_table_id) REFERENCES public.restaurant_tables(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: reservations reservations_package_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_package_id_foreign FOREIGN KEY (package_id) REFERENCES public.packages(id) ON UPDATE CASCADE ON DELETE SET NULL;


--
-- Name: reservations reservations_preferred_area_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_preferred_area_id_foreign FOREIGN KEY (preferred_area_id) REFERENCES public.areas(id) ON UPDATE CASCADE ON DELETE SET NULL;


--
-- Name: reservations reservations_restaurant_table_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_restaurant_table_id_foreign FOREIGN KEY (restaurant_table_id) REFERENCES public.restaurant_tables(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: restaurant_tables restaurant_tables_area_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.restaurant_tables
    ADD CONSTRAINT restaurant_tables_area_id_foreign FOREIGN KEY (area_id) REFERENCES public.areas(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: reviews reviews_reservation_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reviews
    ADD CONSTRAINT reviews_reservation_id_foreign FOREIGN KEY (reservation_id) REFERENCES public.reservations(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- PostgreSQL database dump complete
--

\unrestrict y0DT6HsN3JTi2FVxek4GwG5mab3ptlySz3wGZkc1dxySgUueh37mFJXluCLciqf

