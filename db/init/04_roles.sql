USE restaurant_db;

ALTER TABLE `user`
ADD COLUMN `role` ENUM('admin', 'waiter', 'client')
NOT NULL DEFAULT 'client';
