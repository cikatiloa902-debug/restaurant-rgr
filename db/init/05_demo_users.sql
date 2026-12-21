USE restaurant_db;

INSERT INTO `user` (first_name, last_name, email, password, `role`) VALUES ('Admin', 'Restaurant', 'admin@restaurant.test', '$2y$10$4QENn6EhkwU.vlvqWyHfNe1l5PSvGOIOc9YwX8TB8P666KZXSIkVC', 'admin');
INSERT INTO `user` (first_name, last_name, email, password, `role`) VALUES ('Waiter', 'Restaurant', 'waiter@restaurant.test', '$2y$10$u748AiOWyyTI9YaVsrsyke1R8N4drwI7fX/RKZpZdKgQBSUwd2h2i', 'waiter');
