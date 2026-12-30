-- Deletes all orders but keeps products and photo links. Stock is not changed.
USE technest;
DELETE FROM order_items;
DELETE FROM orders;
