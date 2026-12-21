<?php

	// The legacy v2 admin folder, holding the old app files that are removed below
	if (!defined('FS_DIR_ADMIN')) {
		define('FS_DIR_ADMIN', FS_DIR_APP . (defined('BACKEND_ALIAS') ? BACKEND_ALIAS : 'admin') . '/');
	}

	perform_action('core:delete', [
		FS_DIR_ADMIN . 'addons.widget/addons.inc.php',
		FS_DIR_ADMIN . 'addons.widget/config.inc.php',
		FS_DIR_ADMIN . 'addons.widget/index.html',
		FS_DIR_ADMIN . 'appearance.app/config.inc.php',
		FS_DIR_ADMIN . 'appearance.app/edit_styling.inc.php',
		FS_DIR_ADMIN . 'appearance.app/favicon.inc.php',
		FS_DIR_ADMIN . 'appearance.app/logotype.inc.php',
		FS_DIR_ADMIN . 'appearance.app/template.inc.php',
		FS_DIR_ADMIN . 'appearance.app/template_settings.inc.php',
		FS_DIR_ADMIN . 'catalog.app/attribute_groups.inc.php',
		FS_DIR_ADMIN . 'catalog.app/attribute_values.json.inc.php',
		FS_DIR_ADMIN . 'catalog.app/catalog.inc.php',
		FS_DIR_ADMIN . 'catalog.app/categories.json.inc.php',
		FS_DIR_ADMIN . 'catalog.app/category_picker.inc.php',
		FS_DIR_ADMIN . 'catalog.app/config.inc.php',
		FS_DIR_ADMIN . 'catalog.app/csv.inc.php',
		FS_DIR_ADMIN . 'catalog.app/delivery_statuses.inc.php',
		FS_DIR_ADMIN . 'catalog.app/edit_attribute_group.inc.php',
		FS_DIR_ADMIN . 'catalog.app/edit_category.inc.php',
		FS_DIR_ADMIN . 'catalog.app/edit_delivery_status.inc.php',
		FS_DIR_ADMIN . 'catalog.app/edit_manufacturer.inc.php',
		FS_DIR_ADMIN . 'catalog.app/edit_product.inc.php',
		FS_DIR_ADMIN . 'catalog.app/edit_quantity_unit.inc.php',
		FS_DIR_ADMIN . 'catalog.app/edit_sold_out_status.inc.php',
		FS_DIR_ADMIN . 'catalog.app/edit_supplier.inc.php',
		FS_DIR_ADMIN . 'catalog.app/index.html',
		FS_DIR_ADMIN . 'catalog.app/products.json.inc.php',
		FS_DIR_ADMIN . 'catalog.app/quantity_units.inc.php',
		FS_DIR_ADMIN . 'catalog.app/sold_out_statuses.inc.php',
		FS_DIR_ADMIN . 'catalog.app/suppliers.inc.php',
		FS_DIR_ADMIN . 'countries.app/config.inc.php',
		FS_DIR_ADMIN . 'countries.app/countries.inc.php',
		FS_DIR_ADMIN . 'countries.app/edit_country.inc.php',
		FS_DIR_ADMIN . 'countries.app/index.html',
		FS_DIR_ADMIN . 'currencies.app/config.inc.php',
		FS_DIR_ADMIN . 'currencies.app/currencies.inc.php',
		FS_DIR_ADMIN . 'currencies.app/edit_currency.inc.php',
		FS_DIR_ADMIN . 'currencies.app/index.html',
		FS_DIR_ADMIN . 'customers.app/config.inc.php',
		FS_DIR_ADMIN . 'customers.app/csv.inc.php',
		FS_DIR_ADMIN . 'customers.app/customers.inc.php',
		FS_DIR_ADMIN . 'customers.app/customers.json.inc.php',
		FS_DIR_ADMIN . 'customers.app/customer_picker.inc.php',
		FS_DIR_ADMIN . 'customers.app/edit_customer.inc.php',
		FS_DIR_ADMIN . 'customers.app/get_address.json.inc.php',
		FS_DIR_ADMIN . 'customers.app/index.html',
		FS_DIR_ADMIN . 'customers.app/mailchimp.png',
		FS_DIR_ADMIN . 'customers.app/newsletter.inc.php',
		FS_DIR_ADMIN . 'customers.app/newsletter_recipients.inc.php',
		FS_DIR_ADMIN . 'discussions.widget/config.inc.php',
		FS_DIR_ADMIN . 'discussions.widget/discussions.inc.php',
		FS_DIR_ADMIN . 'discussions.widget/index.html',
		FS_DIR_ADMIN . 'geo_zones.app/config.inc.php',
		FS_DIR_ADMIN . 'geo_zones.app/edit_geo_zone.inc.php',
		FS_DIR_ADMIN . 'geo_zones.app/geo_zones.inc.php',
		FS_DIR_ADMIN . 'geo_zones.app/index.html',
		FS_DIR_ADMIN . 'graphs.widget/config.inc.php',
		FS_DIR_ADMIN . 'graphs.widget/graphs.inc.php',
		FS_DIR_ADMIN . 'graphs.widget/index.html',
		FS_DIR_ADMIN . 'languages.app/config.inc.php',
		FS_DIR_ADMIN . 'languages.app/edit_language.inc.php',
		FS_DIR_ADMIN . 'languages.app/index.html',
		FS_DIR_ADMIN . 'languages.app/languages.inc.php',
		FS_DIR_ADMIN . 'languages.app/storage_encoding.inc.php',
		FS_DIR_ADMIN . 'modules.app/config.inc.php',
		FS_DIR_ADMIN . 'modules.app/edit_module.inc.php',
		FS_DIR_ADMIN . 'modules.app/index.html',
		FS_DIR_ADMIN . 'modules.app/modules.inc.php',
		FS_DIR_ADMIN . 'modules.app/run_job.inc.php',
		FS_DIR_ADMIN . 'orders.app/add_product.inc.php',
		FS_DIR_ADMIN . 'orders.app/config.inc.php',
		FS_DIR_ADMIN . 'orders.app/edit_order.inc.php',
		FS_DIR_ADMIN . 'orders.app/edit_order_status.inc.php',
		FS_DIR_ADMIN . 'orders.app/index.html',
		FS_DIR_ADMIN . 'orders.app/orders.inc.php',
		FS_DIR_ADMIN . 'orders.app/order_statuses.inc.php',
		FS_DIR_ADMIN . 'orders.app/printable_order_copy.inc.php',
		FS_DIR_ADMIN . 'orders.app/printable_packing_slip.inc.php',
		FS_DIR_ADMIN . 'orders.app/product_picker.inc.php',
		FS_DIR_ADMIN . 'orders.widget/config.inc.php',
		FS_DIR_ADMIN . 'orders.widget/index.html',
		FS_DIR_ADMIN . 'orders.widget/orders.inc.php',
		FS_DIR_ADMIN . 'pages.app/config.inc.php',
		FS_DIR_ADMIN . 'pages.app/csv.inc.php',
		FS_DIR_ADMIN . 'pages.app/edit_page.inc.php',
		FS_DIR_ADMIN . 'pages.app/index.html',
		FS_DIR_ADMIN . 'pages.app/pages.inc.php',
		FS_DIR_ADMIN . 'reports.app/config.inc.php',
		FS_DIR_ADMIN . 'reports.app/index.html',
		FS_DIR_ADMIN . 'reports.app/monthly_sales.inc.php',
		FS_DIR_ADMIN . 'reports.app/most_shopping_customers.inc.php',
		FS_DIR_ADMIN . 'reports.app/most_sold_products.inc.php',
		FS_DIR_ADMIN . 'settings.app/config.inc.php',
		FS_DIR_ADMIN . 'settings.app/index.html',
		FS_DIR_ADMIN . 'settings.app/settings.inc.php',
		FS_DIR_ADMIN . 'slides.app/config.inc.php',
		FS_DIR_ADMIN . 'slides.app/edit_slide.inc.php',
		FS_DIR_ADMIN . 'slides.app/index.html',
		FS_DIR_ADMIN . 'slides.app/slides.inc.php',
		FS_DIR_ADMIN . 'stats.widget/config.inc.php',
		FS_DIR_ADMIN . 'stats.widget/index.html',
		FS_DIR_ADMIN . 'stats.widget/stats.inc.php',
		FS_DIR_ADMIN . 'tax.app/config.inc.php',
		FS_DIR_ADMIN . 'tax.app/edit_tax_class.inc.php',
		FS_DIR_ADMIN . 'tax.app/edit_tax_rate.inc.php',
		FS_DIR_ADMIN . 'tax.app/index.html',
		FS_DIR_ADMIN . 'tax.app/tax_classes.inc.php',
		FS_DIR_ADMIN . 'tax.app/tax_rates.inc.php',
		FS_DIR_ADMIN . 'tax.app/tax_rates.json.inc.php',
		FS_DIR_ADMIN . 'translations.app/config.inc.php',
		FS_DIR_ADMIN . 'translations.app/collections.inc.php',
		FS_DIR_ADMIN . 'translations.app/csv.inc.php',
		FS_DIR_ADMIN . 'translations.app/index.html',
		FS_DIR_ADMIN . 'translations.app/scan.inc.php',
		FS_DIR_ADMIN . 'translations.app/translations.inc.php',
		FS_DIR_ADMIN . 'users.app/config.inc.php',
		FS_DIR_ADMIN . 'users.app/edit_user.inc.php',
		FS_DIR_ADMIN . 'users.app/index.html',
		FS_DIR_ADMIN . 'users.app/users.inc.php',
		FS_DIR_ADMIN . 'vmods.app/config.inc.php',
		FS_DIR_ADMIN . 'vmods.app/configure.inc.php',
		FS_DIR_ADMIN . 'vmods.app/download.inc.php',
		FS_DIR_ADMIN . 'vmods.app/edit_vmod.inc.php',
		FS_DIR_ADMIN . 'vmods.app/index.html',
		FS_DIR_ADMIN . 'vmods.app/sources.inc.php',
		FS_DIR_ADMIN . 'vmods.app/view.inc.php',
		FS_DIR_ADMIN . 'vmods.app/vmods.inc.php',
		FS_DIR_ADMIN . 'about.php',
		FS_DIR_ADMIN . 'index.php',
		FS_DIR_ADMIN . 'login.php',
		FS_DIR_ADMIN . 'logout.php',
		FS_DIR_ADMIN . 'search_results.json.php',
		FS_DIR_APP . 'ext/chartist/',
		FS_DIR_APP . 'ext/featherlight/',
		FS_DIR_APP . 'ext/fontawesome/',
		FS_DIR_APP . 'ext/jquery/',
		FS_DIR_APP . 'ext/trumbowyg/',
		FS_DIR_APP . 'ext/index.html',
		FS_DIR_APP . 'cache/.htaccess',
		FS_DIR_APP . 'cache/index.html',
		FS_DIR_APP . 'data/.htaccess',
		FS_DIR_APP . 'data/bad_urls.txt',
		FS_DIR_APP . 'data/blacklist.txt',
		FS_DIR_APP . 'data/whitelist.txt',
		FS_DIR_APP . 'data/captcha.ttf',
		FS_DIR_APP . 'data/index.html',
		FS_DIR_APP . 'images/index.html',
		FS_DIR_APP . 'images/countries/',
		FS_DIR_APP . 'images/languages/',
		FS_DIR_APP .'includes/abstracts/abs_module.inc.php',
		FS_DIR_APP .'includes/abstracts/index.html',
		FS_DIR_APP .'includes/boxes/box_account_links.inc.php',
		FS_DIR_APP .'includes/boxes/box_also_purchased_products.inc.php',
		FS_DIR_APP .'includes/boxes/box_campaign_products.inc.php',
		FS_DIR_APP .'includes/boxes/box_cart.inc.php',
		FS_DIR_APP .'includes/boxes/box_categories.inc.php',
		FS_DIR_APP .'includes/boxes/box_category_tree.inc.php',
		FS_DIR_APP .'includes/boxes/box_contact_us.inc.php',
		FS_DIR_APP .'includes/boxes/box_cookie_notice.inc.php',
		FS_DIR_APP .'includes/boxes/box_customer_service_links.inc.php',
		FS_DIR_APP .'includes/boxes/box_filter.inc.php',
		FS_DIR_APP .'includes/boxes/box_information_links.inc.php',
		FS_DIR_APP .'includes/boxes/box_latest_products.inc.php',
		FS_DIR_APP .'includes/boxes/box_manufacturer_links.inc.php',
		FS_DIR_APP .'includes/boxes/box_manufacturer_logotypes.inc.php',
		FS_DIR_APP .'includes/boxes/box_newsletter_subscribe.inc.php',
		FS_DIR_APP .'includes/boxes/box_popular_products.inc.php',
		FS_DIR_APP .'includes/boxes/box_recently_viewed_products.inc.php',
		FS_DIR_APP .'includes/boxes/box_similar_products.inc.php',
		FS_DIR_APP .'includes/boxes/box_site_footer.inc.php',
		FS_DIR_APP .'includes/boxes/box_site_menu.inc.php',
		FS_DIR_APP .'includes/boxes/box_slides.inc.php',
		FS_DIR_APP .'includes/boxes/index.html',
		FS_DIR_APP .'includes/entities/ent_attribute_group.inc.php',
		FS_DIR_APP .'includes/entities/ent_category.inc.php',
		FS_DIR_APP .'includes/entities/ent_country.inc.php',
		FS_DIR_APP .'includes/entities/ent_currency.inc.php',
		FS_DIR_APP .'includes/entities/ent_customer.inc.php',
		FS_DIR_APP .'includes/entities/ent_delivery_status.inc.php',
		FS_DIR_APP .'includes/entities/ent_email.inc.php',
		FS_DIR_APP .'includes/entities/ent_geo_zone.inc.php',
		FS_DIR_APP .'includes/entities/ent_image.inc.php',
		FS_DIR_APP .'includes/entities/ent_language.inc.php',
		FS_DIR_APP .'includes/entities/ent_link.inc.php',
		FS_DIR_APP .'includes/entities/ent_manufacturer.inc.php',
		FS_DIR_APP .'includes/entities/ent_module.inc.php',
		FS_DIR_APP .'includes/entities/ent_order_status.inc.php',
		FS_DIR_APP .'includes/entities/ent_order.inc.php',
		FS_DIR_APP .'includes/entities/ent_page.inc.php',
		FS_DIR_APP .'includes/entities/ent_product.inc.php',
		FS_DIR_APP .'includes/entities/ent_quantity_unit.inc.php',
		FS_DIR_APP .'includes/entities/ent_slide.inc.php',
		FS_DIR_APP .'includes/entities/ent_sold_out_status.inc.php',
		FS_DIR_APP .'includes/entities/ent_supplier.inc.php',
		FS_DIR_APP .'includes/entities/ent_tax_class.inc.php',
		FS_DIR_APP .'includes/entities/ent_tax_rate.inc.php',
		FS_DIR_APP .'includes/entities/ent_user.inc.php',
		FS_DIR_APP .'includes/entities/ent_view.inc.php',
		FS_DIR_APP .'includes/entities/ent_vmod.inc.php',
		FS_DIR_APP .'includes/entities/index.html',
		FS_DIR_APP .'includes/functions/func_admin.inc.php',
		FS_DIR_APP .'includes/functions/func_captcha.inc.php',
		FS_DIR_APP .'includes/functions/func_catalog.inc.php',
		FS_DIR_APP .'includes/functions/func_csv.inc.php',
		FS_DIR_APP .'includes/functions/func_draw.inc.php',
		FS_DIR_APP .'includes/functions/func_escape.inc.php',
		FS_DIR_APP .'includes/functions/func_file.inc.php',
		FS_DIR_APP .'includes/functions/func_form.inc.php',
		FS_DIR_APP .'includes/functions/func_format.inc.php',
		FS_DIR_APP .'includes/functions/func_general.inc.php',
		FS_DIR_APP .'includes/functions/func_image.inc.php',
		FS_DIR_APP .'includes/functions/func_password.inc.php',
		FS_DIR_APP .'includes/functions/func_reference.inc.php',
		FS_DIR_APP .'includes/functions/func_validate.inc.php',
		FS_DIR_APP .'includes/functions/index.html',
		FS_DIR_APP .'includes/library/index.html',
		FS_DIR_APP .'includes/library/lib_breadcrumbs.inc.php',
		FS_DIR_APP .'includes/library/lib_cache.inc.php',
		FS_DIR_APP .'includes/library/lib_cart.inc.php',
		FS_DIR_APP .'includes/library/lib_currency.inc.php',
		FS_DIR_APP .'includes/library/lib_customer.inc.php',
		FS_DIR_APP .'includes/library/lib_database.inc.php',
		FS_DIR_APP .'includes/library/lib_document.inc.php',
		FS_DIR_APP .'includes/library/lib_event.inc.php',
		FS_DIR_APP .'includes/library/lib_functions.inc.php',
		FS_DIR_APP .'includes/library/lib_language.inc.php',
		FS_DIR_APP .'includes/library/lib_length.inc.php',
		FS_DIR_APP .'includes/library/lib_notices.inc.php',
		FS_DIR_APP .'includes/library/lib_reference.inc.php',
		FS_DIR_APP .'includes/library/lib_route.inc.php',
		FS_DIR_APP .'includes/library/lib_session.inc.php',
		FS_DIR_APP .'includes/library/lib_settings.inc.php',
		FS_DIR_APP .'includes/library/lib_stats.inc.php',
		FS_DIR_APP .'includes/library/lib_tax.inc.php',
		FS_DIR_APP .'includes/library/lib_user.inc.php',
		FS_DIR_APP .'includes/library/lib_vmod.inc.php',
		FS_DIR_APP .'includes/library/lib_volume.inc.php',
		FS_DIR_APP .'includes/library/lib_weight.inc.php',
		FS_DIR_APP .'includes/modules/index.html',
		FS_DIR_APP .'includes/modules/mod_customer.inc.php',
		FS_DIR_APP .'includes/modules/mod_jobs.inc.php',
		FS_DIR_APP .'includes/modules/mod_order_total.inc.php',
		FS_DIR_APP .'includes/modules/mod_order.inc.php',
		FS_DIR_APP .'includes/modules/mod_payment.inc.php',
		FS_DIR_APP .'includes/modules/mod_shipping.inc.php',
		FS_DIR_APP .'includes/modules/customer/index.html',
		FS_DIR_APP .'includes/modules/jobs/index.html',
		FS_DIR_APP .'includes/modules/jobs/job_cache_cleaner.inc.php',
		FS_DIR_APP .'includes/modules/jobs/job_error_reporter.inc.php',
		FS_DIR_APP .'includes/modules/jobs/job_mysql_optimizer.inc.php',
		FS_DIR_APP .'includes/modules/order/index.html',
		FS_DIR_APP .'includes/modules/order_total/index.html',
		FS_DIR_APP .'includes/modules/order_total/ot_payment_fee.inc.php',
		FS_DIR_APP .'includes/modules/order_total/ot_shipping_fee.inc.php',
		FS_DIR_APP .'includes/modules/order_total/ot_subtotal.inc.php',
		FS_DIR_APP .'includes/modules/payment/index.html',
		FS_DIR_APP .'includes/modules/payment/pm_cod.inc.php',
		FS_DIR_APP .'includes/modules/shipping/index.html',
		FS_DIR_APP .'includes/modules/shipping/sm_zone_weight.inc.php',
		FS_DIR_APP .'includes/references/index.html',
		FS_DIR_APP .'includes/references/ref_category.inc.php',
		FS_DIR_APP .'includes/references/ref_country.inc.php',
		FS_DIR_APP .'includes/references/ref_customer.inc.php',
		FS_DIR_APP .'includes/references/ref_manufacturer.inc.php',
		FS_DIR_APP .'includes/references/ref_order_status.inc.php',
		FS_DIR_APP .'includes/references/ref_page.inc.php',
		FS_DIR_APP .'includes/references/ref_product.inc.php',
		FS_DIR_APP .'includes/routes/index.html',
		FS_DIR_APP .'includes/routes/url_category.inc.php',
		FS_DIR_APP .'includes/routes/url_customer_service.inc.php',
		FS_DIR_APP .'includes/routes/url_error_document.inc.php',
		FS_DIR_APP .'includes/routes/url_index.inc.php',
		FS_DIR_APP .'includes/routes/url_information.inc.php',
		FS_DIR_APP .'includes/routes/url_manufacturer.inc.php',
		FS_DIR_APP .'includes/routes/url_order_process.inc.php',
		FS_DIR_APP .'includes/routes/url_product.inc.php',
		FS_DIR_APP .'includes/routes/url_push_jobs.inc.php',
		FS_DIR_APP .'includes/templates/index.html',
		FS_DIR_APP .'includes/templates/default.admin/index.html',
		FS_DIR_APP .'includes/templates/default.admin/css/app.min.css',
		FS_DIR_APP .'includes/templates/default.admin/css/app.min.css.map',
		FS_DIR_APP .'includes/templates/default.admin/css/framework.min.css',
		FS_DIR_APP .'includes/templates/default.admin/css/framework.min.css.map',
		FS_DIR_APP .'includes/templates/default.admin/css/index.html',
		FS_DIR_APP .'includes/templates/default.admin/css/printable.min.css',
		FS_DIR_APP .'includes/templates/default.admin/css/printable.min.css.map',
		FS_DIR_APP .'includes/templates/default.admin/css/variables.css',
		FS_DIR_APP .'includes/templates/default.admin/fonts/index.html',
		FS_DIR_APP .'includes/templates/default.admin/fonts/roboto-v32-latin_latin-ext-700.woff2',
		FS_DIR_APP .'includes/templates/default.admin/fonts/roboto-v32-latin_latin-ext-regular.woff2',
		FS_DIR_APP .'includes/templates/default.admin/images/background.svg',
		FS_DIR_APP .'includes/templates/default.admin/images/index.html',
		FS_DIR_APP .'includes/templates/default.admin/images/loader.svg',
		FS_DIR_APP .'includes/templates/default.admin/images/logotype.svg',
		FS_DIR_APP .'includes/templates/default.admin/js/app.js',
		FS_DIR_APP .'includes/templates/default.admin/js/app.min.js',
		FS_DIR_APP .'includes/templates/default.admin/js/app.min.js.map',
		FS_DIR_APP .'includes/templates/default.admin/layouts/ajax.inc.php',
		FS_DIR_APP .'includes/templates/default.admin/layouts/default.inc.php',
		FS_DIR_APP .'includes/templates/default.admin/layouts/index.html',
		FS_DIR_APP .'includes/templates/default.admin/layouts/login.inc.php',
		FS_DIR_APP .'includes/templates/default.admin/layouts/printable.inc.php',
		FS_DIR_APP .'includes/templates/default.admin/less/app.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework.less',
		FS_DIR_APP .'includes/templates/default.admin/less/index.html',
		FS_DIR_APP .'includes/templates/default.admin/less/printable.less',
		FS_DIR_APP .'includes/templates/default.admin/less/variables.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/animations.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/base.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/breadcrumbs.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/buttons.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/cards.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/chat.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/dropdown.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/effects.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/grid.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/images.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/index.html',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/inputs.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/lists.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/loader.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/media.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/nav.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/normalize.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/notices.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/pagination.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/tables.less',
		FS_DIR_APP .'includes/templates/default.admin/less/framework/typography.less',
		FS_DIR_APP .'includes/templates/default.admin/pages/about.inc.php',
		FS_DIR_APP .'includes/templates/default.admin/pages/doc.inc.php',
		FS_DIR_APP .'includes/templates/default.admin/pages/error_document.inc.php',
		FS_DIR_APP .'includes/templates/default.admin/pages/login.inc.php',
		FS_DIR_APP .'includes/templates/default.admin/views/box_apps_menu.inc.php',
		FS_DIR_APP .'includes/templates/default.admin/views/box_widgets.inc.php',
		FS_DIR_APP .'includes/templates/default.admin/views/breadcrumbs.inc.php',
		FS_DIR_APP .'includes/templates/default.admin/views/notices.inc.php',
		FS_DIR_APP .'includes/templates/default.admin/views/pagination.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/config.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/index.html',
		FS_DIR_APP .'includes/templates/default.catalog/css/app.css',
		FS_DIR_APP .'includes/templates/default.catalog/css/app.min.css',
		FS_DIR_APP .'includes/templates/default.catalog/css/app.min.css.map',
		FS_DIR_APP .'includes/templates/default.catalog/css/checkout.css',
		FS_DIR_APP .'includes/templates/default.catalog/css/checkout.min.css',
		FS_DIR_APP .'includes/templates/default.catalog/css/checkout.min.css.map',
		FS_DIR_APP .'includes/templates/default.catalog/css/framework.css',
		FS_DIR_APP .'includes/templates/default.catalog/css/framework.min.css',
		FS_DIR_APP .'includes/templates/default.catalog/css/framework.min.css.map',
		FS_DIR_APP .'includes/templates/default.catalog/css/index.html',
		FS_DIR_APP .'includes/templates/default.catalog/css/printable.css',
		FS_DIR_APP .'includes/templates/default.catalog/css/printable.min.css',
		FS_DIR_APP .'includes/templates/default.catalog/css/printable.min.css.map',
		FS_DIR_APP .'includes/templates/default.catalog/css/variables.css',
		FS_DIR_APP .'includes/templates/default.catalog/fonts/.htaccess',
		FS_DIR_APP .'includes/templates/default.catalog/fonts/asap-v30-latin_latin-ext-700.woff2',
		FS_DIR_APP .'includes/templates/default.catalog/fonts/asap-v30-latin_latin-ext-regular.woff2',
		FS_DIR_APP .'includes/templates/default.catalog/fonts/index.html',
		FS_DIR_APP .'includes/templates/default.catalog/images/index.html',
		FS_DIR_APP .'includes/templates/default.catalog/images/loader.svg',
		FS_DIR_APP .'includes/templates/default.catalog/js/app.js',
		FS_DIR_APP .'includes/templates/default.catalog/js/app.min.js',
		FS_DIR_APP .'includes/templates/default.catalog/js/app.min.js.map',
		FS_DIR_APP .'includes/templates/default.catalog/js/index.html',
		FS_DIR_APP .'includes/templates/default.catalog/layouts/ajax.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/layouts/blank.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/layouts/checkout.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/layouts/default.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/layouts/index.html',
		FS_DIR_APP .'includes/templates/default.catalog/layouts/printable.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/less/app.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/checkout.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/index.html',
		FS_DIR_APP .'includes/templates/default.catalog/less/printable.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/variables.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/app/boxes.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/app/index.html',
		FS_DIR_APP .'includes/templates/default.catalog/less/app/listing.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/app/product.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/app/theme.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/animations.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/base.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/breadcrumbs.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/buttons.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/cards.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/carousel.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/chat.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/dropdown.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/effects.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/grid.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/images.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/index.html',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/inputs.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/lists.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/loader.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/media.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/nav.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/navbar.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/normalize.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/notices.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/pagination.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/tables.less',
		FS_DIR_APP .'includes/templates/default.catalog/less/framework/typography.less',
		FS_DIR_APP .'includes/templates/default.catalog/pages/categories.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/category.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/checkout.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/create_account.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/customer_service.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/development_mode.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/edit_account.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/error_document.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/index.html',
		FS_DIR_APP .'includes/templates/default.catalog/pages/index.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/information.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/login.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/maintenance_mode.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/manufacturer.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/manufacturers.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/newsletter.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/order_history.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/order_success.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/order.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/page.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/printable_order_copy.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/printable_packing_slip.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/product.ajax.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/product.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/regional_settings.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/reset_password.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/pages/search_results.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_account_links.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_account_login.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_also_purchased_products.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_campaign_products.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_cart.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_categories.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_category_tree.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_checkout_cart.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_checkout_customer.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_checkout_no_items.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_checkout_payment.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_checkout_shipping.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_checkout_summary.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_contact_us.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_cookie_notice.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_customer_service_links.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_filter.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_information_links.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_latest_products.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_manufacturer_links.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_manufacturer_logotypes.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_newsletter_subscribe.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_popular_products.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_product.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_recently_viewed_products.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_similar_products.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_site_footer.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_site_menu.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/box_slides.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/breadcrumbs.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/index.html',
		FS_DIR_APP .'includes/templates/default.catalog/views/listing_category.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/listing_product.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/notices.inc.php',
		FS_DIR_APP .'includes/templates/default.catalog/views/pagination.inc.php',
		FS_DIR_APP .'includes/wrappers/index.html',
		FS_DIR_APP .'includes/wrappers/wrap_http.inc.php',
		FS_DIR_APP .'includes/wrappers/wrap_smtp.inc.php',
		FS_DIR_APP .'includes/app_footer.inc.php',
		FS_DIR_APP .'includes/app_header.inc.php',
		FS_DIR_APP .'includes/autoloader.inc.php',
		FS_DIR_APP .'includes/compatibility.inc.php',
		FS_DIR_APP .'includes/error_handler.inc.php',
		FS_DIR_APP .'includes/index.html',
		FS_DIR_APP . 'logs/.htaccess',
		FS_DIR_APP . 'logs/index.html',
		FS_DIR_APP . 'pages/ajax/cart.json.inc.php',
		FS_DIR_APP . 'pages/ajax/checkout_cart.inc.php',
		FS_DIR_APP . 'pages/ajax/checkout_customer.inc.php',
		FS_DIR_APP . 'pages/ajax/checkout_payment.inc.php',
		FS_DIR_APP . 'pages/ajax/checkout_shipping.inc.php',
		FS_DIR_APP . 'pages/ajax/checkout_summary.inc.php',
		FS_DIR_APP . 'pages/ajax/get_address.json.inc.php',
		FS_DIR_APP . 'pages/ajax/product_options_stock.json.inc.php',
		FS_DIR_APP . 'pages/ajax/index.html',
		FS_DIR_APP . 'pages/ajax/zones.json.inc.php',
		FS_DIR_APP . 'pages/feeds/index.html',
		FS_DIR_APP . 'pages/feeds/sitemap.xml.inc.php',
		FS_DIR_APP . 'pages/categories.inc.php',
		FS_DIR_APP . 'pages/category.inc.php',
		FS_DIR_APP . 'pages/checkout.inc.php',
		FS_DIR_APP . 'pages/create_account.inc.php',
		FS_DIR_APP . 'pages/customer_service.inc.php',
		FS_DIR_APP . 'pages/edit_account.inc.php',
		FS_DIR_APP . 'pages/error_document.inc.php',
		FS_DIR_APP . 'pages/index.html',
		FS_DIR_APP . 'pages/index.inc.php',
		FS_DIR_APP . 'pages/information.inc.php',
		FS_DIR_APP . 'pages/login.inc.php',
		FS_DIR_APP . 'pages/logout.inc.php',
		FS_DIR_APP . 'pages/maintenance_mode.inc.php',
		FS_DIR_APP . 'pages/manufacturer.inc.php',
		FS_DIR_APP . 'pages/manufacturers.inc.php',
		FS_DIR_APP . 'pages/order.inc.php',
		FS_DIR_APP . 'pages/order_history.inc.php',
		FS_DIR_APP . 'pages/order_process.inc.php',
		FS_DIR_APP . 'pages/order_success.inc.php',
		FS_DIR_APP . 'pages/printable_order_copy.inc.php',
		FS_DIR_APP . 'pages/printable_packing_slip.inc.php',
		FS_DIR_APP . 'pages/product.inc.php',
		FS_DIR_APP . 'pages/push_jobs.inc.php',
		FS_DIR_APP . 'pages/regional_settings.inc.php',
		FS_DIR_APP . 'pages/reset_password.inc.php',
		FS_DIR_APP . 'pages/search.inc.php',
		FS_DIR_APP . 'vmods/.cache/',
		FS_DIR_APP . 'vqmod/',
		FS_DIR_APP . 'robots.txt',
	]);

	// Copy default storage directory
	perform_action('copy', [
		FS_DIR_APP . 'install/data/default/storage/' => FS_DIR_STORAGE,
		FS_DIR_APP . 'install/data/default/storage/images/illustration/' => FS_DIR_STORAGE . 'images/illustration/',
		FS_DIR_APP . 'install/data/default/storage/images/favicon*' => FS_DIR_STORAGE .'images/',
		FS_DIR_APP . 'install/data/default/storage/images/no_image.svg' => FS_DIR_STORAGE .'images/',
	]);

	// Move files to trash
	perform_action('core:mkdir', [
		FS_DIR_APP . '.deleteme',
	]);

	perform_action('core:move', [
		FS_DIR_APP . 'includes/config.inc.php' => FS_DIR_APP . '.deleteme/config.inc.php',
		FS_DIR_APP . 'includes/modules/order_total/' => FS_DIR_APP . '.deleteme/order_total/',
		FS_DIR_APP . 'includes/routes/*' => FS_DIR_APP . '.deleteme/routes/',
		FS_DIR_APP . '.htaccess' => FS_DIR_APP . '.deleteme/.htaccess',
		FS_DIR_APP . 'favicon.ico' => FS_DIR_APP . '.deleteme/favicon.ico',
	]);

	echo '<p>Writing fresh new config file... ';

	$timezone = database::query(
		"select `value` from ". DB_PREFIX ."settings
		where `key` = 'store_timezone'
		limit 1;"
	)->fetch('value');

	// Writing fresh new config file
	perform_action('core:copy', [
		FS_DIR_APP . 'install/config' => FS_DIR_STORAGE .'config.inc.php'
	]);

	perform_action('core:modify', [
		FS_DIR_STORAGE .'config.inc.php' => [
			['search' => '{STORAGE_FOLDER}', 'replace' => 'storage'],
			['search' => '{ADMIN_FOLDER}', 'replace' => BACKEND_ALIAS],
			['search' => '{DB_SERVER}', 'replace' => DB_SERVER],
			['search' => '{DB_USERNAME}', 'replace' => DB_USERNAME],
			['search' => '{DB_PASSWORD}', 'replace' => DB_PASSWORD],
			['search' => '{DB_DATABASE}', 'replace' => DB_DATABASE],
			['search' => '{DB_COLLATION}', 'replace' => 'utf8mb4_general_ci'],
			['search' => '{DB_PREFIX}', 'replace' => DB_PREFIX],
			['search' => '{DB_PERSISTENT_CONNECTIONS}', 'replace' => 'false'],
			['search' => '{CLIENT_IP}', 'replace' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'],
			['search' => '{STORE_TIME_ZONE}', 'replace' => $timezone],
			['search' => '{HMAC_KEY_REMEMBER_ME}', 'replace' => bin2hex(random_bytes(32))],
			['search' => '{VAULT_KEY}', 'replace' => bin2hex(random_bytes(32))],
		],
	]);

	// Restrict the access to the config file
	@chmod(FS_DIR_STORAGE .'config.inc.php', 0640);

	// Writing fresh new .htaccess file
	perform_action('core:copy', [
		__DIR__ . '/../htaccess' => FS_DIR_APP . '.htaccess'
	]);

	perform_action('core:modify', [
		FS_DIR_APP . '.htaccess' => [
			['search' => '{WS_DIR_APP}', 'replace' => WS_DIR_APP],
			['search' => '{FS_DIR_APP}', 'replace' => FS_DIR_APP],
		],
	]);

	// Move files to new locations

	foreach (glob(FS_DIR_ADMIN . '*.app') as $directory) {

		// Remove empty directories
		if (!glob($directory . '/*')) {
			perform_action('core:delete', [$directory]);
			continue;
		}

		perform_action('move', [
			$directory.'/*' => FS_DIR_APP . 'backend/apps/' . preg_replace('#\.app$#', '', basename($directory)) .'/',
		]);
	}

	foreach (glob(FS_DIR_ADMIN . '*.widget') as $directory) {

		// Remove empty directories
		if (!glob($directory . '/*')) {
			perform_action('core:delete', [$directory]);
			continue;
		}

		perform_action('core:move', [
			$directory.'/*' => FS_DIR_APP . 'backend/widgets/' . preg_replace('#\.widget$#', '', basename($directory)) .'/',
		]);
	}

	foreach (glob(FS_DIR_APP . 'cache/*') as $file) {
		perform_action('move', [
			$file => preg_replace('#^'. preg_quote(FS_DIR_APP . 'cache/', '#') .'#', FS_DIR_STORAGE .'cache/', $file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'data/*') as $file) {
		perform_action('move', [
			$file => preg_replace('#^'. preg_quote(FS_DIR_APP . 'data/', '#') .'#', FS_DIR_STORAGE .'', $file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'ext/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'assets/' . basename($file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'images/*') as $file) {
		perform_action('move', [
			$file => preg_replace('#^'. preg_quote(FS_DIR_APP . 'images/', '#') .'#', FS_DIR_STORAGE .'images/', $file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/abstracts/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'shared/abstracts/' . basename($file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/boxes/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'frontend/partials/' . basename($file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/entities/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'shared/entities/' . basename($file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/functions/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'shared/functions/' . basename($file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/modules/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'shared/modules/' . basename($file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/modules/customer/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'shared/modules/customer/' . basename($file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/modules/jobs/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'shared/modules/jobs/' . basename($file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/modules/order/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'shared/modules/order/' . basename($file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/modules/order_total/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'shared/modules/order_total/' . basename($file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/modules/payment/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'shared/modules/payment/' . basename($file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/modules/shipping/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'shared/modules/shipping/' . basename($file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/modules/mod_*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'shared/modules/' . basename($file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/references/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'shared/references/' . basename($file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/routes/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'frontend/routes/' . basename($file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/templates/*.catalog/css/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'frontend/templates/default/css/',
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/templates/*.catalog/images/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'frontend/templates/default/images/',
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/templates/*.catalog/layouts/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'frontend/templates/default/layouts/',
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/templates/*.catalog/less/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'frontend/templates/default/less/',
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/templates/*.catalog/js/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'frontend/templates/default/js/',
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/templates/*.catalog/pages/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'frontend/templates/default/pages/',
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/templates/*.catalog/views/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'frontend/templates/default/views/',
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/templates/*.catalog') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'frontend/templates/' . preg_replace('#\.catalog#', '', basename($file)),
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/wrappers/*') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'shared/clients/' . preg_replace('#^wrap_(.*)\.inc\.php$#', '$1_client.inc.php', basename($file)),
		]);
	}

	foreach (glob(FS_DIR_APP . 'includes/*.inc.php') as $file) {
		perform_action('core:move', [
			$file => FS_DIR_APP . 'shared/' . basename($file),
		]);
	}

	foreach (glob(FS_DIR_STORAGE . 'logs/*') as $file) {
		perform_action('move', [
			$file => preg_replace('#^'. preg_quote(FS_DIR_STORAGE . 'logs/', '#') .'#', FS_DIR_STORAGE .'logs/', $file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'vmods/*') as $file) {
		perform_action('move', [
			$file => FS_DIR_STORAGE .'vmods/' . basename($file),
		]);
	}

	foreach (glob(FS_DIR_APP . 'pages/*') as $file) {
		perform_action('core:move', [
			$file => preg_replace('#^'. preg_quote(FS_DIR_APP . 'pages/', '#') .'#', FS_DIR_APP . 'frontend/pages/', $file),
		]);
	}

	// Delete old directories
	perform_action('core:delete', [
		FS_DIR_ADMIN,
		FS_DIR_APP . 'assets/chartist/',
		FS_DIR_APP . 'cache/',
		FS_DIR_APP . 'data/',
		FS_DIR_APP . 'images/',
		FS_DIR_APP . 'includes/',
		FS_DIR_APP . 'logs/',
		FS_DIR_APP . 'ext/',
		FS_DIR_APP . 'pages/',
		FS_DIR_APP . 'vmods/',
	]);

	// Change indentation from spaces to tabs in files
	foreach ([
		FS_DIR_STORAGE .'vmods/*.xml',
		FS_DIR_APP . '.htaccess',
	] as $file_pattern) {

		perform_action('core:custom', [
			$file_pattern => function($file){

				$contents = file_get_contents($file);

				while (true) {
					$contents = preg_replace('#^(\t*)  #m', "$1\t", addcslashes($contents, '\\'), -1, $replacements);
					if (!$replacements) break;
				}

				$contents = preg_replace('#^(\t*)//#m', "$1\t//", $contents);

				return (bool)file_put_contents($file, $contents);
			},
		], 'skip');
	}

	perform_action('core:modify', [
		FS_DIR_APP . '.htaccess' => [
			[
				'search'  => 'RewriteRule ^.*$ index.php?%{QUERY_STRING} [L]',
				'replace' => 'RewriteRule ^ index.php [QSA,L]',
			],
		],
	]);

	// Truncate the values that are wider than the new column width
	// The ALTER below narrows every VARCHAR(256) column, a value that does not fit makes it fail

	database::query(
		"select TABLE_NAME, COLUMN_NAME from information_schema.COLUMNS
		where TABLE_SCHEMA = '". DB_DATABASE ."'
		and TABLE_NAME like '". DB_PREFIX ."%'
		and COLUMN_TYPE like 'varchar(256)'
		order by TABLE_NAME;"
	)->each(function($column){
		database::query(
			"update `". $column['TABLE_NAME'] ."`
			set `". $column['COLUMN_NAME'] ."` = LEFT(`". $column['COLUMN_NAME'] ."`, 248)
			where CHAR_LENGTH(`". $column['COLUMN_NAME'] ."`) > 248;"
		);
	});

	// Change VARCHAR(256) to VARCHAR(248) (InnoDB limitation for index length)
	database::query(
		"select TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT from information_schema.COLUMNS
		where TABLE_SCHEMA = '". DB_DATABASE ."'
		and TABLE_NAME like '". DB_PREFIX ."%'
		and COLUMN_TYPE like 'varchar(256)'
		order by TABLE_NAME;"
	)->each(function($column){
		database::query(
			"alter table `". $column['TABLE_NAME'] ."`
			change column `". $column['COLUMN_NAME'] ."` `". $column['COLUMN_NAME'] ."` ". strtr($column['COLUMN_TYPE'], ['256' => '248']) ." ". (($column['IS_NULLABLE'] == 'YES') ? "NULL" : "NOT NULL") . (!empty($column['COLUMN_DEFAULT']) ? " DEFAULT " . $column['COLUMN_DEFAULT'] : "") .";"
		);
	});

	// Change VARCHAR to CHAR
	database::query(
		"select TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT from information_schema.COLUMNS
		where TABLE_SCHEMA = '". DB_DATABASE ."'
		and TABLE_NAME like '". DB_PREFIX ."%'
		and (COLUMN_NAME like '%country_code%' or COLUMN_NAME like '%language_code%')
		and COLUMN_TYPE = 'varchar(2)'
		order by TABLE_NAME;"
	)->each(function($column){
		database::query(
			"alter table `". $column['TABLE_NAME'] ."`
			change column `". $column['COLUMN_NAME'] ."` `". $column['COLUMN_NAME'] ."` CHAR(2) ". (($column['IS_NULLABLE'] == 'YES') ? "NULL" : "NOT NULL") . (!empty($column['COLUMN_DEFAULT']) ? " DEFAULT " . $column['COLUMN_DEFAULT'] : "") .";"
		);
	});

	database::query(
		"select TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT from information_schema.COLUMNS
		where TABLE_SCHEMA = '". DB_DATABASE ."'
		and TABLE_NAME like '". DB_PREFIX ."%'
		and COLUMN_NAME like '%currency_code%'
		and COLUMN_TYPE = 'varchar(3)'
		order by TABLE_NAME;"
	)->fetch(function($column){
		database::query(
			"alter table `". $column['TABLE_NAME'] ."`
			change column `". $column['COLUMN_NAME'] ."` `". $column['COLUMN_NAME'] ."` CHAR(3) ". (($column['IS_NULLABLE'] == 'YES') ? "NULL" : "NOT NULL") . (!empty($column['COLUMN_DEFAULT']) ? " DEFAULT " . $column['COLUMN_DEFAULT'] : "") .";"
		);
	});

	// Convert Table Charset and Collations
	$collations = database::query(
		"select COLLATION_NAME FROM `information_schema`.`COLLATIONS`
		where CHARACTER_SET_NAME = 'utf8mb4'
		order by COLLATION_NAME;"
	)->fetch_all('COLLATION_NAME');

	database::query(
		"SELECT TABLE_NAME, TABLE_COLLATION FROM information_schema.TABLES
		WHERE TABLE_SCHEMA = '". DB_DATABASE ."'
		AND TABLE_NAME like '". DB_PREFIX ."%'
		order by TABLE_NAME;"
	)->each(function($table) use ($collations) {

		$new_collation = preg_replace('#^(.*?)_.*$#', 'utf8mb4_$1', $table['TABLE_COLLATION']);

		if (!in_array($new_collation, $collations)) {
			if (in_array('utf8mb4_0900_ai_ci', $collations)) {
				$new_collation = 'utf8mb4_0900_ai_ci';
			} else {
				$new_collation = 'utf8mb4_unicode_ci';
			}
		}

		database::query(
			"alter table `". $table['TABLE_NAME'] ."`
			convert to character set utf8mb4 collate ". database::input($new_collation) .";"
		);

		database::query(
			"alter table `". $table['TABLE_NAME'] ."`
			engine=InnoDB;"
		);
	});

	if (in_array('utf8mb4_0900_ai_ci', $collations)) {
		$new_collation = 'utf8mb4_0900_ai_ci';
	} else {
		$new_collation = 'utf8mb4_unicode_ci';
	}

	database::query(
		"alter database `". DB_DATABASE ."`
		default character set utf8mb4 collate ". database::input($new_collation) .";"
	);

	// Rename date_updated to updated_at
	database::query(
		"select TABLE_NAME, COLUMN_NAME from information_schema.COLUMNS
		where TABLE_SCHEMA = '". DB_DATABASE ."'
		and TABLE_NAME like '". DB_PREFIX ."%'
		and COLUMN_NAME = 'date_updated';"
	)->each(function($column) {
		database::query(
			"alter table `". $column['TABLE_NAME'] ."`
			change column `date_updated` `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;"
		);
	});

	// Rename date_created to created_at
	database::query(
		"select TABLE_NAME, COLUMN_NAME from information_schema.COLUMNS
		where TABLE_SCHEMA = '". DB_DATABASE ."'
		and TABLE_NAME like '". DB_PREFIX ."%'
		and COLUMN_NAME = 'date_created';"
	)->each(function($column) {
		database::query(
			"alter table `". $column['TABLE_NAME'] ."`
			change column `date_created` `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;"
		);
	});

	// Remove some indexes if they exist
	if (database::query(
		"select * from INFORMATION_SCHEMA.STATISTICS
		where TABLE_NAME = '". DB_PREFIX ."brands_info'
		and INDEX_NAME = 'brand'
		and INDEX_SCHEMA = '". DB_PREFIX ."brands_info';"
	)->num_rows) {
		database::query(
			"ALTER TABLE `". DB_PREFIX ."brands_info`
			DROP INDEX `manufacturer`;"
		);
	}

	if (database::query(
		"select * from INFORMATION_SCHEMA.STATISTICS
		where TABLE_NAME = '". DB_PREFIX ."brands_info'
		and INDEX_NAME = 'brand_info'
		and INDEX_SCHEMA = '". DB_PREFIX ."brands_info';"
	)->num_rows) {
		database::query(
			"ALTER TABLE `". DB_PREFIX ."manufacturers_info`
			DROP INDEX `brand_info`;"
		);
	}

	// Lowercase admin usernames
	database::query(
		"select id, username from ". DB_PREFIX ."administrators;"
	)->each(function($admin) {
		database::query(
			"update ". DB_PREFIX ."administrators
			set username = '". database::input(strtolower($admin['username'])) ."'
			where id = ". (int)$admin['id'] ."
			limit 1;"
		);
	});

	// Migrate order items
	database::query(
		"select osi.*, p.code as product_code, p.default_image
		from ". DB_PREFIX ."orders_stock_items osi
		left join ". DB_PREFIX ."products p on (p.id = osi.product_id)
		order by osi.id asc;"
	)->each(function($item){

		database::insert(
			"orders_items", [
				'id' => (int)$item['id'],
				'order_id' => (int)$item['order_id'],
				'product_id' => (int)$item['product_id'],
				'code' => $item['product_code'],
				'name' => $item['name'],
				'image' => $item['default_image'],
				'userdata' => $item['userdata'] ? json_encode(unserialize($item['userdata']), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '',
				'quantity' => (float)$item['quantity'],
				'regular_price' => (float)$item['price'],
				'final_price' => (float)$item['price'],
				'tax_class_id' => null,
				'tax_rate' => ((float)$item['tax'] > 0 && (float)$item['price'] > 0 ? round((float)$item['tax'] / (float)$item['price'], 2) : null),
				'discount' => 0,
				'sum' => ((float)$item['price'] * (float)$item['quantity']),
				'sum_tax' => ((float)$item['tax'] * (float)$item['quantity']),
				'priority' => (int)$item['priority'],
			]
		);

		database::query(
			"update ". DB_PREFIX ."orders_stock_items
			set item_id = ". (int)$item['id'] ."
			where id = ". (int)$item['id'] ."
			limit 1;"
		);
	});

	// The customizations that are bound to a stock option are moved to the stock option
	// further down, once the price adjustment has been migrated

	// Migrate PHP serialized userdata to JSON
	database::query(
		"select * from ". DB_PREFIX ."cart_items;"
	)->each(function($item){

		$item['userdata'] = $item['userdata'] ? unserialize($item['userdata']) : [];

		database::query(
			"update ". DB_PREFIX ."cart_items
			set userdata = '". (!empty($item['userdata']) ? json_encode($item['userdata'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '') ."'
			where id = ". (int)$item['id'] ."
			limit 1;"
		);
	});

	// Migrate Stock Options
	database::query(
		"update ". DB_PREFIX ."orders_items oi
		join ". DB_PREFIX ."orders_stock_items osi on (osi.id = oi.id)
		join ". DB_PREFIX ."products_stock_options pso on (pso.product_id = osi.product_id and pso.attributes = osi.attributes)
		set oi.stock_option_id = pso.id
		where oi.stock_option_id is null;"
	);

	// Fall back to the SKU of the ordered stock item
	database::query(
		"update ". DB_PREFIX ."orders_items oi
		join ". DB_PREFIX ."orders_stock_items osi on (osi.id = oi.id)
		join ". DB_PREFIX ."products_stock_options pso on (pso.product_id = osi.product_id and pso.sku = osi.sku)
		set oi.stock_option_id = pso.id
		where oi.stock_option_id is null
		and osi.sku != '';"
	);

	// Set subtotal for all previous orders
	database::query(
		"update ". DB_PREFIX ."orders o
		left join (
			select order_id, sum(sum) as subtotal, sum(sum_tax) as subtotal_tax
			from ". DB_PREFIX ."orders_items
			group by order_id
		) oi on (oi.order_id = o.id)
		set o.subtotal = if(oi.subtotal, oi.subtotal, 0),
			o.subtotal_tax = if(oi.subtotal_tax, oi.subtotal_tax, 0);"
	);

	// Set hostname for recent orders
	database::query(
		"select ip_address from ". DB_PREFIX ."orders
		order by created_at desc
		limit 250;"
	)->each(function($order) {
		database::query(
			"update ". DB_PREFIX ."orders
			set hostname = '". reverse_dns($order['ip_address']) ."'
			where ip_address = '". $order['ip_address'] ."';"
		);
	});

	// Migrate product campaign prices to campaigns
	$campaigns = [];

	database::query(
		"select * from ". DB_PREFIX ."products_campaigns;"
	)->each(function($campaign_product) use (&$campaigns) {

		$valid_from = $campaign_product['start_date'] ? strtotime($campaign_product['start_date']) : false;
		$valid_to = $campaign_product['end_date'] ? strtotime($campaign_product['end_date']) : false;

		$campaign_product['valid_from'] = ($valid_from && $valid_from > 0) ? date('Y-m-d H:i:s', $valid_from) : null;
		$campaign_product['valid_to'] = ($valid_to && $valid_to > 0) ? date('Y-m-d H:i:s', $valid_to) : null;

		$campaigns[$campaign_product['valid_from'].'-'.$campaign_product['valid_to']][] = $campaign_product;
	});

	foreach ($campaigns as $campaign_products) {

		database::insert('campaigns', [
			'name' => '',
			'valid_from' => !empty($campaign_products[0]['valid_from']) ? $campaign_products[0]['valid_from'] : null,
			'valid_to' => !empty($campaign_products[0]['valid_to']) ? $campaign_products[0]['valid_to'] : null,
		]);

		$campaign_id = database::insert_id();

		foreach ($campaign_products as $campaign_product) {

			$prices = array_filter($campaign_product, function ($key) {
				return (preg_match('#^[A-Z]{3}$#', $key));
			}, ARRAY_FILTER_USE_KEY);

			database::insert('products_prices', [
				'product_id' => (int)$campaign_product['product_id'],
				'campaign_id' => (int)$campaign_id,
				'price' => json_encode(array_filter($prices)),
			]);
		}
	}

	database::query(
		"drop table ". DB_PREFIX ."products_campaigns;"
	);

	// Migrate product prices

	$currencies = database::query(
		"select * from ". DB_PREFIX ."currencies;"
	)->fetch_all('code');

	database::query(
		"select * from ". DB_PREFIX ."products_prices
		where campaign_id is null;"
	)->each(function($product_price) use ($currencies) {

		$prices = array_filter($product_price, function ($key) {
			return (preg_match('#^[A-Z]{3}$#', $key));
		}, ARRAY_FILTER_USE_KEY);

		database::query(
			"update ". DB_PREFIX ."products_prices
			set price = '". database::input(json_encode(array_filter($prices))) ."'
			where id = ". (int)$product_price['id'] ."
			limit 1;"
		);
	});

	// Drop currency columns from table
	foreach ($currencies as $currency_code) {
		database::query(
			"alter table ". DB_PREFIX ."products_prices
			drop column `". database::input($currency_code) ."`;"
		);
	}

	// Migrate product custization value prices
	database::query(
		"select * from ". DB_PREFIX ."products_customizations_values;"
	)->each(function($customization_value) {

		$price_adjustment = array_filter($customization_value, function ($key) {
			return (preg_match('#^[A-Z]{3}$#', $key));
		}, ARRAY_FILTER_USE_KEY);

		database::query(
			"update ". DB_PREFIX ."products_customizations_values
			set price_adjustment = '". database::input(json_encode(array_filter($price_adjustment))) ."'
			where id = ". (int)$customization_value['id'] ."
			limit 1;"
		);
	});

	// Drop currency columns from table
	foreach ($currencies as $currency_code) {
		database::query(
			"alter table ". DB_PREFIX ."products_customizations_values
			drop column `". database::input($currency_code) ."`;"
		);
	}

	// Migrate products_customizations price adjustments that are bound to a stock option
	database::query(
		"select * from ". DB_PREFIX ."products_stock_options
		where attributes != '';"
	)->each(function($stock_option) {

		$attributes = preg_split('#\s*,\s*#', $stock_option['attributes'], -1, PREG_SPLIT_NO_EMPTY);
		$attributes = array_map(function($attribute) {
			return explode('-', $attribute);
		}, $attributes);

		foreach ($attributes as $attribute) {
			list($group_id, $value_id) = $attribute;

			database::query(
				"select * from ". DB_PREFIX ."products_customizations_values
				where product_id = ". (int)$stock_option['product_id'] ."
				and group_id = ". (int)$group_id ."
				and value_id = ". (int)$value_id ."
				limit 1;"
			)->fetch(function($customization_value) use ($stock_option) {

				// Only the modifiers the stock option accepts can be carried over

				$price_modifier = in_array($customization_value['price_modifier'], ['+', '%', '*', '=']) ? $customization_value['price_modifier'] : '+';

				database::query(
					"update ". DB_PREFIX ."products_stock_options
					set price_modifier = '". database::input($price_modifier) ."',
						price_adjustment = '". database::input($customization_value['price_adjustment']) ."'
					where id = ". (int)$stock_option['id'] ."
					limit 1;"
				);
			});

			// Remove customization value now as we migrated it to the stock option
			database::query(
				"delete from ". DB_PREFIX ."products_customizations_values
				where product_id = ". (int)$stock_option['product_id'] ."
				and group_id = ". (int)$group_id ."
				and value_id = ". (int)$value_id .";"
			);

			// Delete orpan customization groups
			database::query(
				"delete from ". DB_PREFIX ."products_customizations
				where product_id = ". (int)$stock_option['product_id'] ."
				and group_id not in (
					select group_id from ". DB_PREFIX ."products_customizations_values
					where product_id = ". (int)$stock_option['product_id'] ."
				);"
			);
		}
	});

	// Migrate products (having a quantity but no stock option) to stock options
	database::query(
		"select id, sku, weight, weight_unit, length, width, height, length_unit, quantity
		from ". DB_PREFIX ."products
		where id not in (
			select product_id from ". DB_PREFIX ."products_stock_options
		)
		and quantity != 0;"
	)->each(function($product) {

		database::insert('products_stock_options', [
			'product_id' => (int)$product['id'],
			'sku' => $product['sku'],
			'weight' => (float)$product['weight'],
			'weight_unit' => (int)$product['weight_unit'],
			'length' => (float)$product['length'],
			'width' => (float)$product['width'],
			'height' => (float)$product['height'],
			'length_unit' => (int)$product['length_unit'],
			'quantity' => (int)$product['quantity'],
		]);

		$stock_option_id = database::insert_id();

		database::query(
			"update ". DB_PREFIX ."orders_items
			set stock_option_id = ". (int)$stock_option_id."
			where product_id = ". (int)$product['id'] ."
			and stock_option_id is null;"
		);
	});

	// Migrate stock options to stock items
	database::query(
		"select pso.id, pso.product_id, p.brand_id, p.supplier_id, p.name, pso.sku, p.gtin, p.mpn, p.taric, pso.weight, pso.weight_unit, pso.length, pso.width, pso.height, pso.length_unit, pso.quantity, p.quantity_unit_id, p.purchase_price, p.purchase_price_currency_code, pso.updated_at, pso.created_at
		from ". DB_PREFIX ."products_stock_options pso
		left join ". DB_PREFIX ."products p on (p.id = pso.product_id);"
	)->each(function($stock_option) {

		database::insert('stock_items', [
			'brand_id' => $stock_option['brand_id'] ? (int)$stock_option['brand_id'] : null,
			'supplier_id' => $stock_option['supplier_id'] ? (int)$stock_option['supplier_id'] : null,
			'name' => $stock_option['name'],
			'sku' => $stock_option['sku'],
			'gtin' => $stock_option['gtin'],
			'mpn' => $stock_option['mpn'],
			'taric' => $stock_option['taric'],
			'weight' => (float)$stock_option['weight'],
			'weight_unit' => (int)$stock_option['weight_unit'],
			'length' => (float)$stock_option['length'],
			'width' => (float)$stock_option['width'],
			'height' => (float)$stock_option['height'],
			'length_unit' => (int)$stock_option['length_unit'],
			'quantity' => (int)$stock_option['quantity'],
			'quantity_unit_id' => (int)$stock_option['quantity_unit_id'],
			'purchase_price' => (float)$stock_option['purchase_price'],
			'purchase_price_currency_code' => $stock_option['purchase_price_currency_code'],
			'updated_at' => $stock_option['updated_at'],
			'created_at' => $stock_option['created_at'],
		]);

		$stock_item_id = database::insert_id();

		database::query(
			"update ". DB_PREFIX ."products_stock_options
			set stock_item_id = ". (int)$stock_item_id ."
			where id = ". (int)$stock_option['id'] ."
			limit 1;"
		);

		database::query(
			"update ". DB_PREFIX ."orders_stock_items osi
			join ". DB_PREFIX ."products_stock_options pso on (pso.product_id = osi.product_id and pso.attributes = osi.attributes)
			set osi.stock_item_id = pso.stock_item_id
			where osi.stock_item_id is null
			and pso.stock_item_id is not null;"
		);

		database::query(
			"update ". DB_PREFIX ."orders_stock_items osi
			join ". DB_PREFIX ."products_stock_options pso on (pso.product_id = osi.product_id and pso.sku = osi.sku)
			set osi.stock_item_id = pso.stock_item_id
			where osi.stock_item_id is null
			and osi.sku != ''
			and pso.stock_item_id is not null;"
		);
	});

	// Create initial stock transaction
	database::insert('stock_transactions', [
		'id' => 1,
		'name' => 'Initial Stock Transaction',
		'description' => 'This is an initial system generated stock transaction to deposit stock for all sold items and items in stock. We need this for future inconcistency checks.',
	]);

	// Insert initial stock into stock transactions contents
	database::query(
		"insert into `". DB_PREFIX ."stock_transactions_contents` (transaction_id, stock_item_id, quantity_adjustment)
		select '1', stock_item_id, sum(quantity)
		from `". DB_PREFIX ."products_stock_options`
		group by product_id, stock_item_id;"
	);

	// Append initial stock with sold quantities
	database::query(
		"insert into `". DB_PREFIX ."stock_transactions_contents` (transaction_id, stock_item_id, quantity_adjustment)
		select '1', osi.stock_item_id, sum(osi.quantity)
		from `". DB_PREFIX ."orders_stock_items` osi
		where osi.stock_item_id is not null
		and osi.order_id in (
			select id from `". DB_PREFIX ."orders`
			where order_status_id in (
				select id from `". DB_PREFIX ."order_statuses`
				where stock_action = 'commit'
			)
		)
		group by osi.stock_item_id;"
	);

	// Make all 11 digit unsigned integers standard int(10) unsigned
	database::query(
		"select * from `information_schema`.`COLUMNS`
		where TABLE_SCHEMA = '". database::input(DB_DATABASE) ."'
		and COLUMN_TYPE = 'int(11) unsigned';"
	)->each(function($column) {
		database::query(
			"alter table `". database::input($column['TABLE_NAME']) ."`
			change column `". database::input($column['COLUMN_NAME']) ."` `". database::input($column['COLUMN_NAME']) ."` int(10) unsigned ". ($column['IS_NULLABLE'] == 'YES' ? "null" : "not null") . " ". ($column['COLUMN_DEFAULT'] ? "default ". $column['COLUMN_DEFAULT'] : "") .";"
		);
	});

	// Make all 11 digit unsigned floating points standard float(10,4) unsigned
	database::query(
		"select * from `information_schema`.`COLUMNS`
		where TABLE_SCHEMA = '". database::input(DB_DATABASE) ."'
		and COLUMN_TYPE = 'float(11,4) unsigned';"
	)->each(function($column) {
		database::query(
			"alter table `". database::input($column['TABLE_NAME']) ."`
			change column `". database::input($column['COLUMN_NAME']) ."` `". database::input($column['COLUMN_NAME']) ."` float(10,4) unsigned ". ($column['IS_NULLABLE'] == 'YES' ? "null" : "not null") . " ". ($column['COLUMN_DEFAULT'] ? "default ". $column['COLUMN_DEFAULT'] : "") .";"
		);
	});

	// Move info tables data to main table as JSON
	$collections = [
		[
			'singular' => 'attribute_group',
			'plural' => 'attribute_groups',
		],
		[
			'singular' => 'attribute_value',
			'plural' => 'attribute_values',
		],
		[
			'singular' => 'brand',
			'plural' => 'brands',
		],
		[
			'singular' => 'category',
			'plural' => 'categories',
		],
		[
			'singular' => 'delivery_status',
			'plural' => 'delivery_statuses',
		],
		[
			'singular' => 'order_status',
			'plural' => 'order_statuses',
		],
		[
			'singular' => 'page',
			'plural' => 'pages',
		],
		[
			'singular' => 'product',
			'plural' => 'products',
		],
		[
			'singular' => 'quantity_unit',
			'plural' => 'quantity_units',
		],
		[
			'singular' => 'sold_out_status',
			'plural' => 'sold_out_statuses',
		],
	];

	$aliases = [
		'attribute_group_id' => 'group_id',
		'attribute_value_id' => 'value_id',
	];

	// Migrate settings titles from translations to settings table
	// Only wrap the values that are still plain text, the SQL migration already
	// wrapped the rest in {"en":"..."}. Wrapping twice nests the JSON object.
	database::query(
		"update ". DB_PREFIX ."settings
		set `title` = JSON_SET('{}', '$.en', title)
		where not json_valid(`title`);"
	);

	database::query(
		"update ". DB_PREFIX ."settings
		set `description` = JSON_SET('{}', '$.en', description)
		where not json_valid(`description`);"
	);

	database::query(
		"select * from ". DB_PREFIX ."translations
		where `code` like 'settings_key:title_%';"
	)->each(function($translation) {

		foreach (array_keys(language::$languages) as $language_code) {
			$key = preg_replace('#^settings_key:title_#', '', $translation['code']);
			database::query(
				"update ". DB_PREFIX ."settings
				set title = json_set(title, '$.". $language_code ."', '". database::input($translation['text_'.$language_code] ?? '') ."')
				where `key` = '". database::input($key) ."'
				limit 1;"
			);
		}

		database::query(
			"delete from ". DB_PREFIX ."translations
			where `code` = '". database::input($translation['code']) ."';"
		);
	});

	// Migrate settings descriptions from translations to settings table
	database::query(
		"select * from ". DB_PREFIX ."translations
		where `code` like 'settings_key:description_%';"
	)->each(function($translation) {

		foreach (array_keys(language::$languages) as $language_code) {
			$key = preg_replace('#^settings_key:description_#', '', $translation['code']);
			database::query(
				"update ". DB_PREFIX ."settings
				set description = json_set(description, '$.". $language_code ."', '". database::input($translation['text_'.$language_code] ?? '') ."')
				where `key` = '". database::input($key) ."'
				limit 1;"
			);
		}

		database::query(
			"delete from ". DB_PREFIX ."translations
			where `code` = '". database::input($translation['code']) ."';"
		);
	});

	// Migrate setting group translations to setting groups table
	database::query(
		"update ". DB_PREFIX ."settings_groups
		set `name` = JSON_SET('{}', '$.en', name)
		where not json_valid(`name`);"
	);

	database::query(
		"update ". DB_PREFIX ."settings_groups
		set `description` = JSON_SET('{}', '$.en', description)
		where not json_valid(`description`);"
	);

	database::query(
		"select * from ". DB_PREFIX ."translations
		where `code` like 'settings_group:title_%';"
	)->each(function($translation) {

		foreach (array_keys(language::$languages) as $language_code) {

			$key = preg_replace('#^settings_group:title_#', '', $translation['code']);

			database::query(
				"update ". DB_PREFIX ."settings_groups
				set name = json_set(name, '$.". $language_code ."', '". database::input($translation['text_'.$language_code] ?? '') ."')
				where `key` = '". database::input($key) ."'
				limit 1;"
			);
		}

		database::query(
			"delete from ". DB_PREFIX ."translations
			where `code` = '". database::input($translation['code']) ."';"
		);
	});

	// Migrate setting group descriptions from translations to setting groups table
	database::query(
		"select * from ". DB_PREFIX ."translations
		where `code` like 'settings_group:description_%';"
	)->each(function($translation) {

		foreach (array_keys(language::$languages) as $language_code) {

			$key = preg_replace('#^settings_group:description_#', '', $translation['code']);

			database::query(
				"update ". DB_PREFIX ."settings_groups
				set description = json_set(description, '$.". $language_code ."', '". database::input($translation['text_'.$language_code] ?? '') ."')
				where `key` = '". database::input($key) ."'
				limit 1;"
			);
		}

		database::query(
			"delete from ". DB_PREFIX ."translations
			where `code` = '". database::input($translation['code']) ."';"
		);
	});

	// Step through collections
	database::query("set session group_concat_max_len = 1048576;");

	foreach ($collections as $collection) {

		// Get all columns in main table
		$columns = database::query(
			"show fields from `". DB_PREFIX . $collection['plural'] ."`;"
		)->fetch_all('Field');

		// Get all columns in info table
		$info_columns = [];
		foreach (database::query(
			"show fields from ". DB_PREFIX . $collection['plural'] ."_info;"
		)->fetch_all() as $field) {
			if (in_array($field['Field'], ['id', 'language_code'])) continue;
			if (preg_match('#_id$#', $field['Field'])) continue;
			$info_columns[] = $field['Field'];
		}

		// Create missing columns in main table
		foreach (array_diff($info_columns, $columns) as $column) {
			database::query(
				"alter table `". DB_PREFIX . $collection['plural'] ."`
				add column `". database::input($column) ."` text not null default '{}';"
			);
		}

		// Copy data from info table to main table
		database::query(
			"SELECT `". database::input(strtr($collection['singular'].'_id', $aliases)) ."` as entity_id,
				". implode(',' . PHP_EOL, array_map(function($field){
					return "CONCAT('{', GROUP_CONCAT(CONCAT('\"', language_code, '\":', JSON_QUOTE(`". database::input($field) ."`)) ORDER BY language_code), '}') AS ". $field;
				}, $info_columns)) ."
			from `". DB_PREFIX . database::input($collection['plural']) ."_info`
			group by `". database::input(strtr($collection['singular'].'_id', $aliases)) ."`;"
		)->each(function($info) use ($collection, $info_columns) {

			database::query(
				"update `". DB_PREFIX . database::input($collection['plural']) ."`
				set ". implode(',' . PHP_EOL, array_map(function($field) use ($info) {
					return "`". database::input($field) ."` = '". database::input($info[$field]) ."'";
				}, $info_columns)) ."
				where id = ". (int)$info['entity_id'] ."
				limit 1;"
			);
		});

		// Drop info table
		database::query(
			"drop table `". DB_PREFIX . $collection['plural'] ."_info`;"
		);
	}

	// Add the new `text` JSON column for translations
	database::query(
		"ALTER TABLE `". DB_PREFIX ."translations`
		ADD COLUMN IF NOT EXISTS `text` JSON NOT NULL DEFAULT (JSON_OBJECT()) COMMENT 'TYPE:JSON_TRANSLATIONS' AFTER `code`;"
	);

	// Find existing `text_<code>` columns
	$language_columns = database::query(
		"SELECT COLUMN_NAME
		FROM information_schema.COLUMNS
		WHERE TABLE_SCHEMA = '". database::input(DB_DATABASE) ."'
		AND TABLE_NAME = '". DB_PREFIX ."translations'
		AND COLUMN_NAME LIKE 'text\\_%' ESCAPE '\\\\';"
	)->fetch_all('COLUMN_NAME');

	if ($language_columns) {

    // Build new JSON object: { "en": "...", "sv": "...", ... }
		database::query(
			"UPDATE `". DB_PREFIX ."translations`
			SET `text` = COALESCE(". implode(",\n", array_map(function($column) {
        return "IFNULL(JSON_OBJECT('". database::input(strtok($column, '_')) ."', `". database::input($column) ."`), JSON_OBJECT())";
      }, $language_columns)) .", JSON_OBJECT());"
		);

    // Drop old columns
		database::query(
			"ALTER TABLE `". DB_PREFIX ."translations`
      ". implode(",\n", array_map(function($column) {
        return "DROP COLUMN `". database::input($column) ."`";
      }, $language_columns)) .";"
		);
	}

	// Remove deprecated columns
	database::query(
		"alter table `". DB_PREFIX ."orders_stock_items`
		drop column `attributes`,
		drop column `tax`,
		drop column `product_id`;"
	);

	// Drop deprecated columns from products_stock_options
	database::query(
		"alter table ". DB_PREFIX ."products_stock_options
		drop index `product_stock_option`,
		drop column `attributes`,
		drop column `sku`,
		drop column `weight`,
		drop column `weight_unit`,
		drop column `length`,
		drop column `width`,
		drop column `height`,
		drop column `length_unit`,
		drop column `quantity`;"
	);

	// Merge apps, widgets into a single permissions column
	database::query(
		"alter table `". DB_PREFIX ."administrators`
		add column `permissions` TEXT NOT NULL DEFAULT '{}' AFTER `email`;"
	);

	database::query(
		"select id, apps, widgets from ". DB_PREFIX ."administrators;"
	)->each(function($admin) {

		$permissions = [
			'apps' => $admin['apps'] ? json_decode($admin['apps'], true) : [],
			'widgets' => $admin['widgets'] ? json_decode($admin['widgets'], true) : [],
		];

		foreach (array_keys($permissions['apps']) as $app_id) {
			$permissions['apps'][$app_id] = array_values($permissions['apps'][$app_id]['docs']);
		}

		$permissions = f::array_filter_recursive($permissions);

		database::query(
			"update ". DB_PREFIX ."administrators
			set permissions = '". database::input(json_encode($permissions ?: [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ."'
			where id = ". (int)$admin['id'] ."
			limit 1;"
		);
	});

	database::query(
		"alter table `". DB_PREFIX ."administrators`
		drop column `apps`,
		drop column `widgets`;"
	);

	// Turns the vault on in one pass: establish the key, create the table, encrypt what is already stored

	// The key is a VAULT_KEY define in the gitignored config.inc.php, so it is client data and not app code
	$vault_key = f::crypto_key();

	// Ciphertext that will not read back is unrecoverable
	$vault_probe = 'vault-master-key-probe';

	if (f::crypto_decrypt(f::crypto_encrypt($vault_probe)) !== $vault_probe) {
		throw new Exception('The vault key does not survive an encrypt and decrypt round trip');
	}

	echo '<p>The vault key is in place...</p>' . PHP_EOL;

	// Creates the secrets table, one row per credential, with the base64 envelope in a TEXT column
	if (!database::query(
		"select 1 from information_schema.tables
		where table_schema = '". database::input(DB_DATABASE) ."'
		and table_name = '". database::input(DB_PREFIX .'secrets') ."' limit 1;"
	)->fetch()) {

		database::query(
			"create table `". DB_PREFIX ."secrets` (
				`id` int(10) unsigned not null auto_increment,
				`key` varchar(64) not null default '',
				`envelope` text not null,
				`updated_at` timestamp not null default current_timestamp on update current_timestamp,
				`created_at` timestamp not null default current_timestamp,
				primary key (`id`),
				constraint `key` unique (`key`)
			) engine=InnoDB default charset=utf8mb4;"
		);
	}

	// Encrypts credentials this installation already stores in plain text
	$vault_setting_rows = database::query(
		"select `key`, `value` from ". DB_PREFIX ."settings
		where `function` like 'password%';"
	)->fetch_all();

	foreach ($vault_setting_rows as $vault_setting_row) {

		if (empty($vault_setting_row['value']) || f::crypto_is_encrypted($vault_setting_row['value'])) continue;

		database::query(
			"update ". DB_PREFIX ."settings
			set `value` = '". database::input(f::crypto_encrypt($vault_setting_row['value'])) ."',
				`updated_at` = '". date('Y-m-d H:i:s') ."'
			where `key` = '". database::input($vault_setting_row['key']) ."'
			limit 1;"
		);

		echo '<p>Encrypted setting '. $vault_setting_row['key'] .'</p>' . PHP_EOL;
	}

	$vault_module_types = [
		'chk_' => 'checkout',
		'cm_' => 'customer',
		'job_' => 'jobs',
		'om_' => 'order',
		'ot_' => 'order_total',
		'pm_' => 'payment',
		'sm_' => 'shipping',
		'tm_' => 'translation',
	];

	$vault_modules = database::query(
		"select id, module_id, settings from ". DB_PREFIX ."modules
		order by module_id;"
	)->fetch_all();

	foreach ($vault_modules as $vault_module) {

		$vault_module_id = $vault_module['module_id'];
		$vault_module_settings = json_decode((string)$vault_module['settings'], true);

		if (!is_array($vault_module_settings)) {
			continue;
		}

		$vault_secret_keys = [];

		// The class declares which of its own settings are secrets
		foreach ($vault_module_types as $vault_prefix => $vault_type) {

			if (!str_starts_with($vault_module_id, $vault_prefix)) continue;

			if (!is_file('app://shared/modules/'. $vault_type .'/'. $vault_module_id .'.inc.php')) break;

			try {
				$vault_instance = new $vault_module_id;

				foreach ($vault_instance->settings() as $vault_structure) {

					if (!empty($vault_structure['function']) && preg_match('#^password#', $vault_structure['function'])) {
						$vault_secret_keys[] = $vault_structure['key'];
					}
				}

			} catch (crypto_exception $e) {

				// Skipping would leave this module's secrets in plain text while the migration reported itself done
				throw new Exception($vault_module_id.' cannot be read with the current vault key, so its secrets would be left in plain text. Restore the VAULT_KEY this install was encrypted with and run the migration again. '.$e->getMessage(), 0, $e);

			} catch (Throwable $e) {

				echo '<p>Skipped '. $vault_module_id .' ('.$e->getMessage().')</p>' . PHP_EOL;
			}

			break;
		}

		if (!$vault_secret_keys) continue;

		$vault_encrypted = [];

		foreach (array_unique($vault_secret_keys) as $vault_secret_key) {

			if (empty($vault_module_settings[$vault_secret_key]) || f::crypto_is_encrypted((string)$vault_module_settings[$vault_secret_key])) continue;

			$vault_module_settings[$vault_secret_key] = f::crypto_encrypt((string)$vault_module_settings[$vault_secret_key]);
			$vault_encrypted[] = $vault_secret_key;
		}

		if (!$vault_encrypted) continue;

		database::query(
			"update ". DB_PREFIX ."modules
			set settings = '". database::input(f::format_json($vault_module_settings)) ."'
			where id = ". (int)$vault_module['id'] ."
			limit 1;"
		);

		echo '<p>Encrypted '. $vault_module_id .' ('. implode(', ', $vault_encrypted) .')</p>' . PHP_EOL;
	}
