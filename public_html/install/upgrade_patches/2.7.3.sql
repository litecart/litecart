ALTER TABLE `lc_customers`
DROP COLUMN `date_blocked_until`,
DROP COLUMN `login_attempts`;
-- -----
ALTER TABLE `lc_users` DROP COLUMN `login_attempts`;
-- -----
UPDATE `lc_order_statuses`
SET stock_action = 'reserve'
WHERE stock_action = ''
AND state IN ('processing', 'returning');
-- -----
UPDATE `lc_order_statuses`
SET stock_action = 'none'
WHERE stock_action = '';