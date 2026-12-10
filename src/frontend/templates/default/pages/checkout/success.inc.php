<main id="main" class="container">
	<div id="content">
		{{notices}}

		<article id="box-order-success" class="card" data-id="<?= $order['id'] ?>" data-total="<?= currency::format_raw($order['total'], $order['currency_code']) ?>" data-total-tax="<?= currency::format_raw($order['total_tax'], $order['currency_code']) ?>" data-currency-code="<?= $order['currency_code'] ?>" data-transaction-id="<?= $order['payment_transaction_id'] ?>" aria-label="<?= f::escape_attr(t('title_order_completed', 'Your order was completed successfully!')) ?>">

			<header class="card-header">
				<h1 class="card-title"><?= strtr(t('title_order_completed', 'Your order #{order_id} was completed successfully!'), ['{order_id}' => $order['id']]) ?></h1>
			</header>

			<div class="card-body">
				<p><?= t('description_order_completed', 'Thank you for your purchase. An order confirmation email has been sent. We will process your order shortly.') ?></p>

				<ul class="items list-unstyled" aria-label="<?= f::escape_attr(t('title_ordered_items', 'Ordered Items')) ?>">
					<?php foreach ($order['items'] as $item) { ?>
					<li class="item" data-id="<?= $item['product_id'] ?>" data-sku="<?= $item['code'] ?>" data-name="<?= f::escape_html($item['name']) ?>" data-price="<?= currency::format_raw($item['final_price'], $order['currency_code'], $order['currency_value']) ?>" data-quantity="<?= (float)$item['quantity'] ?>">
						<?= (float)$item['quantity'] ?> x <?= f::escape_html($item['name']) ?>
					</li>
					<?php } ?>
				</ul>

				<p>
					<strong><?= t('title_order_total', 'Order Total') ?></strong>: <?= currency::format($order['total'], false, $order['currency_code'], $order['currency_value']) ?>
				</p>

				<p>
					<a href="{{printable_link|escape}}" target="_blank" rel="noopener noreferrer"><?= t('description_click_printable_copy', 'Click here for a printable copy') ?></a>
				</p>
			</div>
		</article>
	</div>
</main>
