-- Restaurant database
-- Query performance optimization

-- Reservation search by date
CREATE INDEX idx_reservation_date
ON `reservation` (`reserved_date`);

-- Covering index for revenue analytics
CREATE INDEX idx_transaction_date_amount
ON `transaction` (`transaction_date`, `amount`);