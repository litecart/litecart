<?php

	function catalog_categories_query(int|array|null $parent_ids=null, array $filter=[]): database_statement {

		if ($parent_ids && !is_array($parent_ids)) {
			$parent_ids = [$parent_ids];
		}

		$sql_language_column = function($column, $language_code=null, $default_language_code=null) {
			if (!$language_code) $language_code = database::input(language::$selected['code']);
			if (!$default_language_code) $default_language_code = database::input(settings::get('default_language_code'));
			return "ifnull(nullif(json_value($column, '$.". database::input($language_code) ."'), ''), json_value($column, '$.". database::input($default_language_code) ."'))";
		};

		$statement = database::prepare(
			"with recursive category_descendants as (
				select id as root_id, id as descendant_id
				from ". DB_PREFIX ."categories
				union all
				select cd.root_id, c2.id
				from category_descendants cd
				join ". DB_PREFIX ."categories c2 on c2.parent_id = cd.descendant_id
			)

			select c.id, c.parent_id, c.image, c.priority, c.updated_at, ctv.num_products, c2.num_subcategories,
				". $sql_language_column('c.name') ." as name,
				". $sql_language_column('c.short_description') ." as short_description

			from ". DB_PREFIX ."categories c

			left join (
				select cd.root_id as category_id, count(distinct ptc.product_id) as num_products
				from category_descendants cd
				left join ". DB_PREFIX ."products_to_categories ptc on (ptc.category_id = cd.descendant_id)
				group by cd.root_id
			) ctv on (ctv.category_id = c.id)

			left join (
				select parent_id, count(id) as num_subcategories
				from ". DB_PREFIX ."categories
				where status
				group by parent_id
			) c2 on (c2.parent_id = c.id)

			where c.status
			and ". ($parent_ids ? "c.parent_id in ('". implode("', '", database::input($parent_ids)) ."')" : "c.parent_id is null") ."

			order by c.priority asc, name asc;"
		);

		return $statement;
	}

	function catalog_categories_search_query(array $filter=[]): database_statement {

		if (!empty($filter['categories'])) {
			$filter['categories'] = array_filter($filter['categories']);
		}

		$sql_language_column = function($column, $language_code=null, $default_language_code=null) {
			if (!$language_code) $language_code = database::input(language::$selected['code']);
			if (!$default_language_code) $default_language_code = database::input(settings::get('default_language_code'));
			return "ifnull(nullif(json_value($column, '$.". database::input($language_code) ."'), ''), json_value($column, '$.". database::input($default_language_code) ."'))";
		};

		$sql_select_relevance = [];
		$sql_where = [];

		if (!empty($filter['query'])) {

			$code_regex = f::format_regex_code($filter['query']);
			$query_fulltext = f::escape_mysql_fulltext($filter['query']);

			$sql_select_relevance[] = (
				"if(". $sql_language_column('c.name') ." like '%". database::input($query_fulltext) ."%', 10, 0)"
			);

			$sql_select_relevance[] = (
				"if(". $sql_language_column('c.short_description') ." like '%". database::input($query_fulltext) ."%', 5, 0)"
			);

			$sql_select_relevance[] = (
				"if(". $sql_language_column('c.description') ." like '%". database::input($query_fulltext) ."%', 5, 0)"
			);

			$sql_select_relevance[] = (
				"if(". $sql_language_column('c.synonyms') ." like '%". database::input($query_fulltext) ."%', 10, 0)"
			);
		}

		if (!empty($filter['tags'])) {
			$sql_select_relevance['tags'] = (
				"if(find_in_set('". implode("', p.tags), 1, 0) + if(find_in_set('", database::input($filter['tags'])) ."', p.tags), 1, 0)"
			);
		}

		if (!empty($filter['exclude_categories'])) {
			$sql_where['exclude_categories'] = (
				"and c.id not in ('". implode("', '", database::input($filter['exclude_categories'])) ."')"
			);
		}

		// Relevance is 0 without a search term, so the query returns no rows
		$statement = (
			"select c.id, c.parent_id, c.image, c.priority, c.updated_at,
				". $sql_language_column('c.name') ." as name,
				". $sql_language_column('c.short_description') ." as short_description,
				(". implode(" + ", $sql_select_relevance ?: ["0"]) .") as relevance

			from ". DB_PREFIX ."categories c

			left join (
				select category_id, count(product_id) as num_products
				from ". DB_PREFIX ."products_to_categories
				group by category_id
			) ptc on (ptc.category_id = c.id)

			left join (
				select parent_id, count(id) as num_subcategories
				from ". DB_PREFIX ."categories
				where status
				group by parent_id
			) c2 on (c2.parent_id = c.id)

			where c.status
			and (ptc.num_products > 0 or c2.num_subcategories > 0)
			". (!empty($sql_where) ? implode(PHP_EOL . "and ", $sql_where) : "") ."

			having relevance > 0

			order by relevance desc
			". (!empty($filter['limit']) ? "limit ". (!empty($filter['offset']) ? (int)$filter['offset'] . ", " : "") . (int)$filter['limit'] : "") .";"
		);

		return database::prepare($statement);
	}

	// Filter function using AND syntax
	function catalog_products_query(array $filter=[]): database_statement {

		if (!is_array($filter)) {
			throw new Error('Invalid array filter for products query');
		}

		if (!empty($filter['categories'])) {
			$filter['categories'] = array_filter($filter['categories']);
		}

		if (!empty($filter['brands'])) {
			$filter['brands'] = array_filter($filter['brands']);
		}

		if (!empty($filter['attributes'])) {
			$filter['attributes'] = array_filter($filter['attributes']);
		}

		if (!empty($filter['products'])) {
			$filter['products'] = array_filter($filter['products']);
		}

		if (!empty($filter['exclude_products'])) {
			$filter['exclude_products'] = array_filter($filter['exclude_products']);
		}

		if (empty($filter['sort'])) {
			$filter['sort'] = !empty($filter['query']) ? 'relevance' : 'popularity';
		}

		$sql_inner_sort = [];
		$sql_outer_sort = [];
		$sql_select_relevance = [];

		if (!empty($filter['campaigns_first'])) {
			$sql_outer_sort[] = "if(pp.final_price is not null and pp.final_price < pp.regular_price, 0, 1)";
		}

		switch ($filter['sort']) {

			case 'name':
				$sql_outer_sort[] = "name asc";
				break;

			case 'price':
				$sql_outer_sort[] = "final_price asc";
				break;

			case 'date':
				$sql_inner_sort[] = "p.created_at desc";
				$sql_outer_sort[] = "p.created_at desc";
				break;

			case 'popularity':
				$sql_outer_sort[] = "st.views desc";
				break;

			case 'products':
				if (empty($filter['products'])) break;
				$sql_inner_sort[] = "Field(p.id, '". implode("', '", $filter['products']) ."')";
				$sql_outer_sort[] = "Field(p.id, '". implode("', '", $filter['products']) ."')";
				break;

			case 'random':
				$sql_outer_sort[] = "rand()";
				break;
		}

		$sql_inner_where = [];
		$sql_outer_where = [];
		$sql_join = [];

		$sql_inner_where['status'] = "p.status";

		$sql_language_column = function($column, $language_code=null, $default_language_code=null) {
			if (!$language_code) $language_code = database::input(language::$selected['code']);
			if (!$default_language_code) $default_language_code = database::input(settings::get('default_language_code'));
			return "ifnull(nullif(json_value($column, '$.". database::input($language_code) ."'), ''), json_value($column, '$.". database::input($default_language_code) ."'))";
		};

		$sql_price_column = function($column) {
			return "coalesce(". implode(", ", f::array_each(currency::$currencies, fn($currency) =>
				"if(json_value(`". database::input($column) ."`, '$.". database::input($currency['code']) ."') != 0, json_value(`". database::input($column) ."`, '$.". database::input($currency['code']) ."') * ". $currency['value'] .", null)"
			)) . ")";
		};

		// Free text query, matched against name, description, product code and stock item identifiers
		if (!empty($filter['query'])) {

			$code_regex = f::format_regex_code($filter['query']);
			$query_fulltext = addcslashes(database::input($filter['query']), '%_');

			$sql_match = [
				'name' => $sql_language_column('p.name') ." like '%". $query_fulltext ."%'",
				'short_description' => $sql_language_column('p.short_description') ." like '%". $query_fulltext ."%'",
				'description' => $sql_language_column('p.description') ." like '%". $query_fulltext ."%'",
				'code' => "p.code regexp '". database::input($code_regex) ."'",
				'stock_item' => "p.id in (
					select product_id from ". DB_PREFIX ."products_stock_options
					where stock_item_id in (
						select id from ". DB_PREFIX ."stock_items
						where sku regexp '". database::input($code_regex) ."'
						or gtin regexp '". database::input($code_regex) ."'
						or mpn regexp '". database::input($code_regex) ."'
					)
				)",
			];

			$sql_inner_where['query'] = "(". implode(" or ", $sql_match) .")";

			$sql_select_relevance[] = "if(". $sql_match['code'] .", 5, 0)";
			$sql_select_relevance[] = "if(". $sql_match['stock_item'] .", 5, 0)";
			$sql_select_relevance[] = "if(". $sql_match['name'] .", 3, 0)";
			$sql_select_relevance[] = "if(". $sql_match['short_description'] .", 2, 0)";
			$sql_select_relevance[] = "if(". $sql_match['description'] .", 1, 0)";
		}

		if ($filter['sort'] == 'relevance' && !empty($sql_select_relevance)) {
			$sql_outer_sort[] = "relevance desc";
		}

		// In stock only
		if (!empty($filter['stock'])) {
			$sql_outer_where[] = "(ifnull(pso.num_stock_options, 0) = 0 or pso.quantity_available > 0)";
		}

		if (!empty($filter['featured'])) {
			$sql_inner_where['featured'] = "featured = 1";
		}

		if (!empty($filter['categories'])) {
			$sql_inner_where['categories'] = (
				"p.id in (
					select product_id from ". DB_PREFIX ."products_to_categories
					where category_id in ('". implode("', '", database::input($filter['categories'])) ."')
				)"
			);
		}

		if (!empty($filter['attributes']) && is_array($filter['attributes'])) {

			$sql_where_attributes = [];

			foreach ($filter['attributes'] as $group_id => $values) {
				$sql_where_attributes[] = (
					"p.id in (
						select product_id from ". DB_PREFIX ."products_attributes
						where (group_id = ". (int)$group_id ." and (value_id in ('". implode("', '", database::input($values)) ."') or custom_value in ('". implode("', '", database::input($values)) ."')))
					)"
				);
			}

			$sql_inner_where['attributes'] = implode(PHP_EOL . "and ", $sql_where_attributes);
		}

		if (!empty($filter['products'])) {
			$sql_inner_where['products'] = "p.id in ('". implode("', '", database::input($filter['products'])) ."')";
		}

		if (!empty($filter['product_name'])) {
			$sql_inner_where['product_name'] = $sql_language_column('p.name') ." like '%". addcslashes(database::input($filter['product_name']), '%_') ."%'";
		}

		if (!empty($filter['brands'])) {
			$sql_inner_where['brands'] = "p.brand_id in ('". implode("', '", database::input($filter['brands'])) ."')";
		}

		if (!empty($filter['tags'])) {
			$sql_inner_where['tags'] = "(". implode(" or ", f::array_each(database::input($filter['tags']), fn($keyword) =>
				"find_in_set('". database::input($keyword) ."', p.tags)"
			)) .")";
		}

		if (!empty($filter['purchased'])) {
			$sql_inner_where['purchased'] = "p.id in (select product_id from ". DB_PREFIX ."orders_items group by product_id)";
		}

		if (!empty($filter['exclude_products'])) {
			$sql_inner_where['exclude_products'] = "p.id not in ('". implode("', '", database::input($filter['exclude_products'])) ."')";
		}

		$statement = (
			"select p.*, b.id as brand_id, b.name as brand_name,
				pp.regular_price,
				if(csd.scope_discount is not null, least(pp.final_price, round(pp.final_price * (1 - csd.scope_discount / 100), 4)), pp.final_price) as final_price,
				csd.scope_discount as campaign_scope_discount,
				ifnull(pso.num_stock_options, 0) as num_stock_options, pso.total_quantity, pso.quantity_available,
				pa.attributes, ss.hidden

			from (
				select p.id, p.delivery_status_id, p.sold_out_status_id, p.code, p.brand_id, p.tags, p.default_image as image,
					p.recommended_price, p.tax_class_id, p.quantity_unit_id, p.created_at,
					". $sql_language_column('p.name') ." as name,
					". $sql_language_column('p.short_description') ." as short_description
					". (!empty($sql_select_relevance) ? ",(". implode(" + ", $sql_select_relevance) .") as relevance" : "") ."

				from ". DB_PREFIX ."products p

				where ". implode(" and ", $sql_inner_where) ."
				and (p.valid_from is null or p.valid_from <= '". date('Y-m-d H:i:s') ."')
				and (p.valid_to is null or p.valid_to >= '". date('Y-m-d H:i:s') ."')

				". ((!empty($sql_inner_sort) && !empty($filter['limit'])) ? "order by " . implode(",", $sql_inner_sort) : "") ."
				". ((!empty($filter['limit']) && empty($filter['sql_outer_where']) && empty($filter['campaign']) && empty($sql_inner_where['prices'])) ? "limit ". (!empty($filter['offset']) ? (int)$filter['offset'] . ", " : "") . (int)$filter['limit'] : "") ."
			) p

			left join (
				select
					pso.product_id,
					pso.id as stock_option_id,
					count(pso.id) as num_stock_options,
					sum(si.quantity) as total_quantity,
					sum(si.quantity - coalesce(oi.quantity_reserved, 0)) as quantity_available
				from ". DB_PREFIX ."products_stock_options pso

				left join ". DB_PREFIX ."stock_items si on (si.id = pso.stock_item_id)

				left join (
					select oi.stock_option_id, sum(oi.quantity) as quantity_reserved
					from ". DB_PREFIX ."orders_items oi
					left join ". DB_PREFIX ."orders o on (o.id = oi.order_id)
					where o.order_status_id in (
						select id from ". DB_PREFIX ."order_statuses
						where stock_action = 'reserve'
					)
					group by oi.stock_option_id
				) oi on (oi.stock_option_id = pso.id)
				group by pso.product_id
			) pso on (pso.product_id = p.id)

			". (($filter['sort'] === 'popularity') ?
			"left join (
				select entity_id as product_id, sum(count) as views
				from ". DB_PREFIX ."statistics
				where entity_type = 'product'
				and measure_group_type = 'week'
				and measure_group_value in ('". date('Y-W') ."', '". date('Y-W') ."')
				group by entity_id
			) st on st.product_id = p.id"
			: "") ."

			left join (
				select product_id, max(". $sql_price_column('price') .") as regular_price, min(". $sql_price_column('price') .") as final_price
				from ". DB_PREFIX ."products_prices
				where (customer_group_id is null or customer_group_id = ". (int)customer::$data['group_id'] .")
				and (geo_zone_id is null or geo_zone_id in (
					select geo_zone_id from ". DB_PREFIX ."zones_to_geo_zones
					where country_code = '". database::input(customer::$data['country_code']) ."'
					and (zone_code = '' or zone_code is null or zone_code = '". database::input(customer::$data['zone_code']) ."')
				))
				and (campaign_id is null or campaign_id in (
					select id from ". DB_PREFIX ."campaigns
					where status
					and (valid_from is not null and valid_from <= '". date('Y-m-d H:i:s') ."')
					and (valid_to is not null and valid_to >= '". date('Y-m-d H:i:s') ."')
				))
				group by product_id
			) pp on (pp.product_id = p.id)

			left join (
				select product_id, group_concat(concat(group_id, '-', if(custom_value != '', custom_value, value_id)) separator ',') as attributes
				from ". DB_PREFIX ."products_attributes
				group by product_id
				order by id
			) pa on (p.id = pa.product_id)

			left join ". DB_PREFIX ."brands b on (b.id = p.brand_id)

			left join ". DB_PREFIX ."sold_out_statuses ss on (p.sold_out_status_id = ss.id)

			left join (
				select product_id, round(avg(rating), 1) as rating
				from ". DB_PREFIX ."reviews
				where status
				group by product_id
			) pr on (pr.product_id = p.id)

			left join (
				select product_id, max(scope_discount) as scope_discount from (
					select ptc.product_id, c.discount_percent as scope_discount
					from ". DB_PREFIX ."campaigns c
					join ". DB_PREFIX ."campaigns_scopes cs on (cs.campaign_id = c.id and cs.scope_type = 'category')
					join ". DB_PREFIX ."products_to_categories ptc on (ptc.category_id = cs.scope_id)
					where c.status
					and c.discount_mode = 'percentage'
					and c.discount_percent > 0
					and (c.valid_from is null or c.valid_from <= '". date('Y-m-d H:i:s') ."')
					and (c.valid_to is null or c.valid_to >= '". date('Y-m-d H:i:s') ."')
					union all
					select pr.id as product_id, c.discount_percent as scope_discount
					from ". DB_PREFIX ."campaigns c
					join ". DB_PREFIX ."campaigns_scopes cs on (cs.campaign_id = c.id and cs.scope_type = 'brand')
					join ". DB_PREFIX ."products pr on (pr.brand_id = cs.scope_id)
					where c.status
					and c.discount_mode = 'percentage'
					and c.discount_percent > 0
					and (c.valid_from is null or c.valid_from <= '". date('Y-m-d H:i:s') ."')
					and (c.valid_to is null or c.valid_to >= '". date('Y-m-d H:i:s') ."')
				) scope_discounts
				group by product_id
			) csd on (csd.product_id = p.id)

			where (
				(ifnull(pso.num_stock_options, 0) = 0 or pso.quantity_available > 0 or ss.hidden != 1)
				". (!empty($sql_outer_where) ? "and ". implode(" and ", $sql_outer_where) : "") ."
				". (!empty($filter['sql_where']) ? "and (". $filter['sql_where'] .")" : "") ."
				". (!empty($filter['campaign']) ? "and (pp.final_price is not null and pp.final_price > 0)" : "") ."
				". (!empty($filter['price_range']['min']) ? "and pp.final_price >= ". (float)$filter['price_range']['min'] : "") ."
				". (!empty($filter['price_range']['max']) ? "and pp.final_price <= ". (float)$filter['price_range']['max'] : "") ."
			)

			group by p.id

			". (!empty($sql_outer_sort) ? "order by ". implode(",", $sql_outer_sort) : "") ."
			". (!empty($filter['limit']) && (!empty($filter['product_name']) || !empty($filter['campaign']) || !empty($sql_inner_where['prices'])) ? "limit ". (!empty($filter['offset']) ? (int)$filter['offset'] . ", " : "") . (int)$filter['limit'] : "") .";"
		);

		return database::prepare($statement);
	}

	// Facet counts for one group, scoped by the other active filters
	function catalog_facets_query(string $group, array $filter=[]): database_statement {

		if (!in_array($group, ['category', 'brand', 'attribute'])) {
			throw new Error('Invalid facet group for catalog facets query');
		}

		$sql_where = [
			"p.status",
			"(p.valid_from is null or p.valid_from <= '". date('Y-m-d H:i:s') ."')",
			"(p.valid_to is null or p.valid_to >= '". date('Y-m-d H:i:s') ."')",
		];

		$sql_language_column = function($column, $language_code=null, $default_language_code=null) {
			if (!$language_code) $language_code = database::input(language::$selected['code']);
			if (!$default_language_code) $default_language_code = database::input(settings::get('default_language_code'));
			return "ifnull(nullif(json_value($column, '$.". database::input($language_code) ."'), ''), json_value($column, '$.". database::input($default_language_code) ."'))";
		};

		$sql_price_column = function($column) {
			return "coalesce(". implode(", ", f::array_each(currency::$currencies, fn($currency) =>
				"if(json_value(`". database::input($column) ."`, '$.". database::input($currency['code']) ."') != 0, json_value(`". database::input($column) ."`, '$.". database::input($currency['code']) ."') * ". $currency['value'] .", null)"
			)) . ")";
		};

		// Free text query
		if (!empty($filter['query'])) {

			$code_regex = f::format_regex_code($filter['query']);
			$query_fulltext = addcslashes(database::input($filter['query']), '%_');

			$sql_where[] = "(
				". $sql_language_column('p.name') ." like '%". $query_fulltext ."%'
				or ". $sql_language_column('p.short_description') ." like '%". $query_fulltext ."%'
				or ". $sql_language_column('p.description') ." like '%". $query_fulltext ."%'
				or p.code regexp '". database::input($code_regex) ."'
				or p.id in (
					select product_id from ". DB_PREFIX ."products_stock_options
					where stock_item_id in (
						select id from ". DB_PREFIX ."stock_items
						where sku regexp '". database::input($code_regex) ."'
						or gtin regexp '". database::input($code_regex) ."'
						or mpn regexp '". database::input($code_regex) ."'
					)
				)
			)";
		}

		// Categories, except when counting categories
		if ($group != 'category' && !empty($filter['categories'])) {
			$sql_where[] = "p.id in (
				select product_id from ". DB_PREFIX ."products_to_categories
				where category_id in ('". implode("', '", database::input($filter['categories'])) ."')
			)";
		}

		// Brands, except when counting brands
		if ($group != 'brand' && !empty($filter['brands'])) {
			$sql_where[] = "p.brand_id in ('". implode("', '", database::input($filter['brands'])) ."')";
		}

		// Attributes, except when counting attributes
		if ($group != 'attribute' && !empty($filter['attributes'])) {
			foreach ($filter['attributes'] as $attribute_group_id => $values) {
				$sql_where[] = "p.id in (
					select product_id from ". DB_PREFIX ."products_attributes
					where group_id = ". (int)$attribute_group_id ."
					and (value_id in ('". implode("', '", database::input($values)) ."') or custom_value in ('". implode("', '", database::input($values)) ."'))
				)";
			}
		}

		// Price range
		if (!empty($filter['price_range']['min']) || !empty($filter['price_range']['max'])) {
			$sql_where[] = "p.id in (
				select product_id from ". DB_PREFIX ."products_prices
				where (customer_group_id is null or customer_group_id = ". (int)customer::$data['group_id'] .")
				and (geo_zone_id is null or geo_zone_id in (
					select geo_zone_id from ". DB_PREFIX ."zones_to_geo_zones
					where country_code = '". database::input(customer::$data['country_code']) ."'
					and (zone_code = '' or zone_code is null or zone_code = '". database::input(customer::$data['zone_code']) ."')
				))
				group by product_id
				having min(". $sql_price_column('price') .") ". (!empty($filter['price_range']['min']) ? ">= ". (float)$filter['price_range']['min'] : "") ." ". (!empty($filter['price_range']['max']) ? "<= ". (float)$filter['price_range']['max'] : "") ."
			)";
		}

		// Availability
		$sql_where[] = "(
			ifnull(pso.num_stock_options, 0) = 0
			or pso.quantity_available > 0
			or ifnull(ss.hidden, 0) != 1
		)";

		$sql_join = "
			left join (
				select
					pso.product_id,
					count(pso.id) as num_stock_options,
					sum(si.quantity - ifnull(oi.quantity_reserved, 0)) as quantity_available
				from ". DB_PREFIX ."products_stock_options pso

				left join ". DB_PREFIX ."stock_items si on (si.id = pso.stock_item_id)

				left join (
					select oi.stock_option_id, sum(oi.quantity) as quantity_reserved
					from ". DB_PREFIX ."orders_items oi
					left join ". DB_PREFIX ."orders o on (o.id = oi.order_id)
					where o.order_status_id in (
						select id from ". DB_PREFIX ."order_statuses
						where stock_action = 'reserve'
					)
					group by oi.stock_option_id
				) oi on (oi.stock_option_id = pso.id)
				group by pso.product_id
			) pso on (pso.product_id = p.id)

			left join ". DB_PREFIX ."sold_out_statuses ss on (ss.id = p.sold_out_status_id)
		";

		switch ($group) {

			case 'category':
				$statement = (
					"select pc.category_id as id, count(distinct p.id) as num_products
					from ". DB_PREFIX ."products p

					left join ". DB_PREFIX ."products_to_categories pc on (pc.product_id = p.id)
					". $sql_join ."

					where ". implode(" and ", $sql_where) ."
					and pc.category_id is not null

					group by pc.category_id;"
				);
				break;

			case 'brand':
				$statement = (
					"select p.brand_id as id, count(distinct p.id) as num_products
					from ". DB_PREFIX ."products p
					". $sql_join ."

					where ". implode(" and ", $sql_where) ."
					and p.brand_id is not null

					group by p.brand_id;"
				);
				break;

			case 'attribute':
				$statement = (
					"select pa.group_id as group_id, pa.value_id as id, count(distinct p.id) as num_products
					from ". DB_PREFIX ."products p

					left join ". DB_PREFIX ."products_attributes pa on (pa.product_id = p.id)
					". $sql_join ."

					where ". implode(" and ", $sql_where) ."
					and pa.value_id is not null

					group by pa.group_id, pa.value_id;"
				);
				break;
		}

		return database::prepare($statement);
	}

	// Search function using OR syntax
	function catalog_products_search_query(array $filter=[]): database_statement {

		if (!is_array($filter)) {
			throw new Error('Invalid array filter for products query');
		}

		if (!empty($filter['categories'])) {
			$filter['categories'] = array_filter($filter['categories']);
		}

		if (!empty($filter['brands'])) {
			$filter['brands'] = array_filter($filter['brands']);
		}

		if (!empty($filter['products'])) {
			$filter['products'] = array_filter($filter['products']);
		}

		if (!empty($filter['exclude_products'])) {
			$filter['exclude_products'] = array_filter($filter['exclude_products']);
		}

		$sql_select_relevance = [];
		$sql_join = [];
		$sql_inner_where = [];
		$sql_outer_where = [];
		$sql_order_by = "relevance desc";

		$sql_language_column = function($column, $language_code=null, $default_language_code=null) {
			if (!$language_code) $language_code = database::input(language::$selected['code']);
			if (!$default_language_code) $default_language_code = database::input(settings::get('default_language_code'));
			return "ifnull(nullif(json_value($column, '$.". database::input($language_code) ."'), ''), json_value($column, '$.". database::input($default_language_code) ."'))";
		};

		$sql_price_column = function($column) {
			return "coalesce(". implode(", ", f::array_each(currency::$currencies, fn($currency) =>
				"if(json_value(`". database::input($column) ."`, '$.". database::input($currency['code']) ."') != 0, json_value(`". database::input($column) ."`, '$.". database::input($currency['code']) ."') * ". $currency['value'] .", null)"
			)) . ")";
		};

		if (!empty($filter['query'])) {

			$code_regex = f::format_regex_code($filter['query']);

			$sql_select_relevance[] = (
				"if(p.code regexp '". database::input($code_regex) ."', 5, 0)"
			);

			$sql_select_relevance[] = (
				"if(p.id in (
					select product_id from ". DB_PREFIX ."products_stock_options
					where stock_item_id in (
						select id from ". DB_PREFIX ."stock_items
						where sku regexp '". database::input($code_regex) ."'
						or gtin regexp '". database::input($code_regex) ."'
						or mpn regexp '". database::input($code_regex) ."'
					)
				), 5, 0)"
			);

			$sql_select_relevance[] = (
				"if(". $sql_language_column('p.name') ." like '%". addcslashes(database::input($filter['query']), '%_') ."%', 3, 0)"
			);

			$sql_select_relevance[] = (
				"if(". $sql_language_column('p.short_description') ." like '%". addcslashes(database::input($filter['query']), '%_') ."%', 2, 0)"
			);

			$sql_select_relevance[] = (
				"if(". $sql_language_column('p.description') ." like '%". addcslashes(database::input($filter['query']), '%_') ."%', 1, 0)"
			);
		}

		if (!empty($filter['product_name'])) {
			$sql_select_relevance['product_name'] = (
				"if(". $sql_language_column('p.name') ." like '%". addcslashes(database::input($filter['product_name']), '%_') ."%', 1, 0)"
			);
		}

		if (!empty($filter['products'])) {
			$sql_select_relevance['categories'] = (
				"if(p.id in ('". implode("', '", database::input($filter['products'])) ."'), 1, 0)"
			);
		}

		if (!empty($filter['categories'])) {
			$sql_select_relevance['categories'] = (
				"if(p.id in (
					select product_id from ". DB_PREFIX ."products_to_categories
					where category_id in ('". implode("', '", database::input($filter['categories'])) ."')
				), 1, 0)"
			);
		}

		if (!empty($filter['brands'])) {
			$sql_select_relevance['brands'] = (
				"if(p.brand_id in ('". implode("', '", database::input($filter['brands'])) ."'), 1, 0)"
			);
		}

		if (!empty($filter['attributes']) && is_array($filter['attributes'])) {

			$sql_where_attributes = [];

			foreach ($filter['attributes'] as $group_id => $values) {
				$sql_where_attributes[] = (
					"(pa.group_id = ". (int)$group_id ." and (pa.value_id in ('". implode("', '", database::input($values)) ."') or pa.custom_value in ('". implode("', '", database::input($values)) ."')))"
				);
			}

			$sql_select_relevance['attributes'] = (
				"if(p.id in (
					select pa.product_id from ". DB_PREFIX ."products_attributes pa
					where ". implode(" or ", $sql_where_attributes) ."
				), 1, 0)"
			);
		}

		if (!empty($filter['tags'])) {
			$sql_select_relevance['tags'] = (
				"if(find_in_set('". implode("', p.tags), 1, 0) + if(find_in_set('", database::input($filter['tags'])) ."', p.tags), 1, 0)"
			);
		}

		$sql_inner_where['status'] = "p.status";

		if (!empty($filter['exclude_products'])) {
			$sql_inner_where['exclude_products'] = (
				"p.id not in ('". implode("', '", database::input($filter['exclude_products'])) ."')"
			);
		}

		if (!empty($filter['campaigns'])) {
			$sql_outer_where['campaigns'] = (
				"(pp.final_price is not null and pp.final_price > 0)"
			);
		}

		if (!empty($filter['featured'])) {
			$sql_inner_where['featured'] = "featured = 1";
		}

		$sql_outer_where[] = "(ifnull(pso.num_stock_options, 0) = 0 or pso.quantity_available > 0 or ss.hidden != 1)";

		if (!empty($filter['price_range']['min'])) {
			$sql_outer_where[] = "final_price >= ". (float)$filter['price_range']['min'];
		}

		if (!empty($filter['price_range']['max'])) {
			$sql_outer_where[] = "final_price <= ". (float)$filter['price_range']['max'];
		}

		if (!empty($filter['sort'])) {
			$sql_order_by = match($filter['sort']) {
				'name' => "name asc",
				'price' => "final_price asc",
				'date' => "created_at desc",
				'rand' => "rand()",
				'popularity' => "st.views desc",
				'relevance' => "relevance desc",
				default => 'st.views desc',
			};
		}

		// Relevance is 0 without a search term, so the query returns no rows
		$statement = (
			"select p.*, b.name as brand_name, pp.regular_price, pp.final_price,
				ifnull(pso.num_stock_options, 0) as num_stock_options, pso.total_quantity, pso.quantity_available, pa.attributes

			from (
				select id, delivery_status_id, sold_out_status_id,code,	brand_id,	tags,	default_image as image, recommended_price, tax_class_id, quantity_unit_id, created_at,
					". $sql_language_column('p.name') ." as name,
					". $sql_language_column('p.short_description') ." as short_description,
					(
						". implode(" + ", $sql_select_relevance ?: ["0"]) ."
					) as relevance
				from ". DB_PREFIX ."products p
				where ". implode(" and ", $sql_inner_where) ."
				and (valid_from is null or valid_from <= '". date('Y-m-d H:i:s') ."')
				and (valid_to is null or valid_to >= '". date('Y-m-d H:i:s') ."')
				having relevance > 0
			) p

			left join (
				select
					pso.product_id,
					pso.id as stock_option_id,
					count(pso.id) as num_stock_options,
					sum(si.quantity) as total_quantity,
					sum(si.quantity - coalesce(oi.quantity_reserved, 0)) as quantity_available
				from ". DB_PREFIX ."products_stock_options pso

				left join ". DB_PREFIX ."stock_items si on (si.id = pso.stock_item_id)

				left join (
					select oi.stock_option_id, sum(oi.quantity) as quantity_reserved
					from ". DB_PREFIX ."orders_items oi
					left join ". DB_PREFIX ."orders o on (o.id = oi.order_id)
					where o.order_status_id in (
						select id from ". DB_PREFIX ."order_statuses
						where stock_action = 'reserve'
					)
					group by oi.stock_option_id
				) oi on (oi.stock_option_id = pso.id)
				group by pso.product_id
			) pso on (pso.product_id = p.id)

			". ((isset($filter['sort']) && $filter['sort'] === 'popularity') ?
			"left join (
				select entity_id as product_id, sum(count) as views
				from ". DB_PREFIX ."statistics
				where entity_type = 'product'
				and measure_group_type = 'week'
				and measure_group_value in ('". date('Y-W') ."', '". date('Y-W') ."')
				group by entity_id
			) st on st.product_id = p.id"
			: "") ."

			left join (
				select product_id, max(". $sql_price_column('price') .") as regular_price, min(". $sql_price_column('price') .") as final_price
				from ". DB_PREFIX ."products_prices
				where (customer_group_id is null or customer_group_id = ". (int)customer::$data['group_id'] .")
				and (geo_zone_id is null or geo_zone_id in (
					select geo_zone_id from ". DB_PREFIX ."zones_to_geo_zones
					where country_code = '". database::input(customer::$data['country_code']) ."'
					and (zone_code = '' or zone_code is null or zone_code = '". database::input(customer::$data['zone_code']) ."')
				))
				and (campaign_id is null or campaign_id in (
					select id from ". DB_PREFIX ."campaigns
					where status
					and (valid_from is not null and valid_from <= '". date('Y-m-d H:i:s') ."')
					and (valid_to is not null and valid_to >= '". date('Y-m-d H:i:s') ."')
				))
				group by product_id
			) pp on (pp.product_id = p.id)

			left join (
				select product_id, group_concat(concat(group_id, '-', if(custom_value != '', custom_value, value_id)) separator ',') as attributes
				from ". DB_PREFIX ."products_attributes
				group by product_id
				order by id
			) pa on (p.id = pa.product_id)

			left join ". DB_PREFIX ."brands b on (b.id = p.brand_id)

			left join ". DB_PREFIX ."sold_out_statuses ss on (p.sold_out_status_id = ss.id)

			". (!empty($sql_outer_where) ? "where (". implode(PHP_EOL . "and ", $sql_outer_where) .")" : "") ."

			group by p.id
			having relevance > 0

			". (!empty($sql_order_by) ? "order by ". $sql_order_by : "") ."
			". (!empty($filter['limit']) ? "limit ". (!empty($filter['offset']) ? (int)$filter['offset'] . ", " : "") . (int)$filter['limit'] : "") .";"
		);

		return database::prepare($statement);
	}
