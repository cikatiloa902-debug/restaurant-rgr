-- Restaurant database
-- Principle of least privilege
-- Application database account

GRANT SELECT, INSERT, UPDATE, DELETE
ON `restaurant_db`.`user`
TO 'restaurant_app'@'%';

GRANT SELECT, INSERT, UPDATE, DELETE
ON `restaurant_db`.`order`
TO 'restaurant_app'@'%';

GRANT SELECT, INSERT, UPDATE, DELETE
ON `restaurant_db`.`order_item`
TO 'restaurant_app'@'%';

GRANT SELECT, INSERT, UPDATE, DELETE
ON `restaurant_db`.`reservation`
TO 'restaurant_app'@'%';

GRANT SELECT, INSERT, UPDATE, DELETE
ON `restaurant_db`.`food`
TO 'restaurant_app'@'%';

GRANT SELECT, INSERT, UPDATE, DELETE
ON `restaurant_db`.`drink`
TO 'restaurant_app'@'%';

GRANT SELECT, INSERT, UPDATE, DELETE
ON `restaurant_db`.`chef`
TO 'restaurant_app'@'%';

GRANT SELECT, INSERT, UPDATE, DELETE
ON `restaurant_db`.`chef_specialty`
TO 'restaurant_app'@'%';

GRANT SELECT, INSERT, UPDATE, DELETE
ON `restaurant_db`.`notification`
TO 'restaurant_app'@'%';

GRANT SELECT, INSERT, UPDATE, DELETE
ON `restaurant_db`.`transaction`
TO 'restaurant_app'@'%';

-- Audit history: read and append only

GRANT SELECT, INSERT
ON `restaurant_db`.`audit_log`
TO 'restaurant_app'@'%';

-- Remove broad database-level privileges

REVOKE ALL PRIVILEGES
ON `restaurant\_db`.*
FROM 'restaurant_app'@'%';