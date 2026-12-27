UPDATE `lc_order_statuses`
SET stock_action = 'reserve'
WHERE stock_action = ''
AND state IN ('processing', 'returning');
-- -----
UPDATE `lc_order_statuses`
SET stock_action = 'none'
WHERE stock_action = '';
