--
-- PostgreSQL database dump
--

\restrict A0Rgv2CuRgITlRiTqWrxysOfK35RieTb6VwfehzGtqbyPvEhNKE6anrXavrZUqI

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

--
-- Data for Name: reservations; Type: TABLE DATA; Schema: public; Owner: macbookair
--

INSERT INTO public.reservations (id, reservation_code, customer_name, customer_phone, customer_email, guest_count, reservation_date, start_at, end_at, restaurant_table_id, package_id, special_request, reservation_status, payment_method, payment_status, subtotal, total_amount, package_snapshot, created_at, updated_at, idempotency_key, payment_reference, paid_at, booking_type, preferred_area_id, occasion, seating_notes, arrangement_status, admin_notes, quoted_total, is_estimate) VALUES (1, 'DJ7S8AZL', 'Demo Pending', '+60120000001', NULL, 2, '2026-11-14', '2026-11-14 19:00:00', '2026-11-14 21:00:00', 1, NULL, 'DEMO data — DEMO-PENDING-1', 'pending', 'pay_at_restaurant', 'unpaid', 0.00, 0.00, NULL, '2026-11-12 00:20:53', '2026-11-12 00:20:53', NULL, NULL, NULL, 'standard', NULL, NULL, NULL, NULL, NULL, NULL, false);
INSERT INTO public.reservations (id, reservation_code, customer_name, customer_phone, customer_email, guest_count, reservation_date, start_at, end_at, restaurant_table_id, package_id, special_request, reservation_status, payment_method, payment_status, subtotal, total_amount, package_snapshot, created_at, updated_at, idempotency_key, payment_reference, paid_at, booking_type, preferred_area_id, occasion, seating_notes, arrangement_status, admin_notes, quoted_total, is_estimate) VALUES (2, '2LS2VAAE', 'Demo Confirmed', '+60120000002', NULL, 4, '2026-11-15', '2026-11-15 19:00:00', '2026-11-15 21:00:00', 3, NULL, 'DEMO data — DEMO-CONFIRMED-1', 'confirmed', 'pay_at_restaurant', 'pending_verification', 0.00, 0.00, NULL, '2026-11-12 00:20:53', '2026-11-12 00:20:53', NULL, NULL, NULL, 'standard', NULL, NULL, NULL, NULL, NULL, NULL, false);
INSERT INTO public.reservations (id, reservation_code, customer_name, customer_phone, customer_email, guest_count, reservation_date, start_at, end_at, restaurant_table_id, package_id, special_request, reservation_status, payment_method, payment_status, subtotal, total_amount, package_snapshot, created_at, updated_at, idempotency_key, payment_reference, paid_at, booking_type, preferred_area_id, occasion, seating_notes, arrangement_status, admin_notes, quoted_total, is_estimate) VALUES (3, 'VWVHNR8A', 'Demo Completed', '+60120000003', NULL, 2, '2026-11-07', '2026-11-07 19:00:00', '2026-11-07 21:00:00', 2, NULL, 'DEMO data — DEMO-COMPLETED-1', 'completed', 'pay_at_restaurant', 'paid', 0.00, 0.00, NULL, '2026-11-12 00:20:53', '2026-11-12 00:40:44', NULL, NULL, NULL, 'standard', NULL, NULL, NULL, NULL, NULL, NULL, false);
INSERT INTO public.reservations (id, reservation_code, customer_name, customer_phone, customer_email, guest_count, reservation_date, start_at, end_at, restaurant_table_id, package_id, special_request, reservation_status, payment_method, payment_status, subtotal, total_amount, package_snapshot, created_at, updated_at, idempotency_key, payment_reference, paid_at, booking_type, preferred_area_id, occasion, seating_notes, arrangement_status, admin_notes, quoted_total, is_estimate) VALUES (5, 'WWRCKKDR', 'gf', '546656', NULL, 2, '2026-11-21', '2026-11-21 18:00:00', '2026-11-21 20:00:00', 6, 1, NULL, 'completed', 'pay_at_restaurant', 'paid', 149.00, 149.00, '{"id":1,"name":"Romantic Dinner","price":149,"addons":[]}', '2026-11-20 02:40:06', '2026-11-20 05:02:21', '3827cbd5-0f5d-44ca-ae83-dc0cf67b1216', NULL, '2026-11-20 05:02:17', 'standard', NULL, NULL, NULL, NULL, NULL, NULL, false);
INSERT INTO public.reservations (id, reservation_code, customer_name, customer_phone, customer_email, guest_count, reservation_date, start_at, end_at, restaurant_table_id, package_id, special_request, reservation_status, payment_method, payment_status, subtotal, total_amount, package_snapshot, created_at, updated_at, idempotency_key, payment_reference, paid_at, booking_type, preferred_area_id, occasion, seating_notes, arrangement_status, admin_notes, quoted_total, is_estimate) VALUES (4, 'DDUBWYCE', 'Daffa Putra', '+601168739223', 'daffaptralhafizh@gmail.com', 25, '2026-11-21', '2026-11-21 19:00:00', '2026-11-21 21:00:00', NULL, 2, NULL, 'completed', 'bank_transfer_manual', 'paid', 674.00, 674.00, '{"id":2,"name":"Birthday Celebration","price":299,"pricing_policy":"per_guest","included_guests":10,"additional_guests":15,"extra_mode":"same","addons":[],"surcharge_label":"Tamu tambahan \u2014 menu sama paket (15 \u00d7 RM 25.00)","surcharge":375}', '2026-11-20 02:38:00', '2026-11-20 05:03:00', 'c76cd238-1714-4fcc-a7ca-a435390f4395', NULL, '2026-11-20 05:03:00', 'group', 3, NULL, NULL, 'confirmed', NULL, NULL, false);
INSERT INTO public.reservations (id, reservation_code, customer_name, customer_phone, customer_email, guest_count, reservation_date, start_at, end_at, restaurant_table_id, package_id, special_request, reservation_status, payment_method, payment_status, subtotal, total_amount, package_snapshot, created_at, updated_at, idempotency_key, payment_reference, paid_at, booking_type, preferred_area_id, occasion, seating_notes, arrangement_status, admin_notes, quoted_total, is_estimate) VALUES (6, 'TP2VSAR4', 'Daffa Putra', '49298329', 'daffaptralhafizh@gmail.com', 2, '2026-11-20', '2026-11-20 17:00:00', '2026-11-20 19:00:00', 1, 1, 'fwe', 'confirmed', 'bank_transfer_manual', 'paid', 149.00, 149.00, '{"id":1,"name":"Romantic Dinner","price":149,"addons":[]}', '2026-11-20 05:16:37', '2026-11-20 05:17:36', '1cd30d4f-cf48-4983-9f3e-41768c3362fa', NULL, '2026-11-20 05:17:36', 'standard', NULL, NULL, NULL, NULL, NULL, NULL, false);


--
-- Data for Name: reservation_items; Type: TABLE DATA; Schema: public; Owner: macbookair
--

INSERT INTO public.reservation_items (id, reservation_id, menu_id, menu_name_snapshot, unit_price_snapshot, quantity, subtotal, created_at, updated_at) VALUES (1, 3, 1, 'Nasi Goreng', 22.00, 2, 44.00, '2026-11-12 00:20:53', '2026-11-12 00:20:53');


--
-- Data for Name: reservation_table_allocations; Type: TABLE DATA; Schema: public; Owner: macbookair
--

INSERT INTO public.reservation_table_allocations (id, reservation_id, restaurant_table_id, created_at, updated_at) VALUES (1, 4, 11, '2026-11-20 02:45:30', '2026-11-20 02:45:30');
INSERT INTO public.reservation_table_allocations (id, reservation_id, restaurant_table_id, created_at, updated_at) VALUES (2, 4, 13, '2026-11-20 02:45:30', '2026-11-20 02:45:30');


--
-- Data for Name: reviews; Type: TABLE DATA; Schema: public; Owner: macbookair
--

INSERT INTO public.reviews (id, reservation_id, rating, comment, is_approved, created_at, updated_at) VALUES (1, 3, 5, 'Excellent food and service. Demo review.', true, '2026-11-12 00:20:53', '2026-11-12 00:20:53');


--
-- Name: reservation_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: macbookair
--

SELECT pg_catalog.setval('public.reservation_items_id_seq', 1, true);


--
-- Name: reservation_table_allocations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: macbookair
--

SELECT pg_catalog.setval('public.reservation_table_allocations_id_seq', 2, true);


--
-- Name: reservations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: macbookair
--

SELECT pg_catalog.setval('public.reservations_id_seq', 6, true);


--
-- Name: reviews_id_seq; Type: SEQUENCE SET; Schema: public; Owner: macbookair
--

SELECT pg_catalog.setval('public.reviews_id_seq', 1, true);


--
-- PostgreSQL database dump complete
--

\unrestrict A0Rgv2CuRgITlRiTqWrxysOfK35RieTb6VwfehzGtqbyPvEhNKE6anrXavrZUqI

