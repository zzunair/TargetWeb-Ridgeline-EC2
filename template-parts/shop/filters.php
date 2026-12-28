<?php
/**
 * Shop filters. A sticky sidebar on desktop, a drawer below 1024px.
 *
 * @package RIDGELINE
 *
 * @var array $args { term: ?WP_Term, total: int }
 */

$term   = $args['term'];
$total  = (int) $args['total'];
$action = preg_replace( '#/page/\d+/?#', '/', strtok( (string) wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ), '?' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
$chosen = array(
	'fcat'   => ridgeline_filter_values( 'fcat' ),
	'fbrand' => ridgeline_filter_values( 'fbrand' ),
	'fstock' => ridgeline_filter_values( 'fstock' ),
);
$attrs  = ridgeline_attr_filters();

$groups = array();
$groups[] = array(
	'title'   => 'Availability',
	'name'    => 'fstock[]',
	'key'     => 'fstock',
	'options' => array(
		array( 'instock', 'In stock', null ),
		array( 'outofstock', 'Out of stock', null ),
	),
);

$is_cat_archive = $term && 'product_cat' === $term->taxonomy;
$filter_lines   = static function ( $terms ) {
	if ( is_wp_error( $terms ) || ! $terms ) {
		return array();
	}
	if ( ! function_exists( 'ridgeline_excluded_product_lines' ) ) {
		return $terms;
	}
	$excluded_lines = ridgeline_excluded_product_lines();
	return array_values(
		array_filter(
			$terms,
			static function ( $t ) use ( $excluded_lines ) {
				return ! in_array( strtolower( $t->slug ), $excluded_lines, true )
					&& ! in_array( strtolower( $t->name ), $excluded_lines, true );
			}
		)
	);
};

$cat_args = array(
	'taxonomy'   => 'product_cat',
	'hide_empty' => true,
	'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
);

$cat_terms = array();
if ( $is_cat_archive ) {
	$cat_terms = $filter_lines( get_terms( array_merge( $cat_args, array( 'parent' => $term->term_id ) ) ) );
}
if ( ! $cat_terms ) {
	// Include subcategories too, since top-level buckets like "Equipment" are excluded.
	$cat_terms = $filter_lines( get_terms( $cat_args ) );
}
if ( $cat_terms ) {
	$groups[] = array(
		'title'   => 'Product Lines',
		'name'    => 'fcat[]',
		'key'     => 'fcat',
		'options' => array_map(
			static function ( $t ) {
				return array( $t->slug, $t->name, $t->count );
			},
			$cat_terms
		),
	);
}

if ( ! ( $term && 'product_brand' === $term->taxonomy ) ) {
	$brands = ridgeline_brands();
	if ( $brands ) {
		$groups[] = array(
			'title'   => 'Brand',
			'name'    => 'fbrand[]',
			'key'     => 'fbrand',
			'options' => array_map(
				static function ( $t ) {
					return array( $t->slug, $t->name, $t->count );
				},
				$brands
			),
		);
	}
}

foreach ( wc_get_attribute_taxonomies() as $attribute ) {
	$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
	$values   = taxonomy_exists( $taxonomy ) ? get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => true ) ) : array();
	if ( is_wp_error( $values ) || ! $values ) {
		continue;
	}
	$groups[] = array(
		'title'   => $attribute->attribute_label,
		'name'    => 'fattr[' . $taxonomy . '][]',
		'key'     => $taxonomy,
		'options' => array_map(
			static function ( $t ) {
				return array( $t->slug, $t->name, $t->count );
			},
			$values
		),
	);
}

// phpcs:disable WordPress.Security.NonceVerification
$bounds   = function_exists( 'ridgeline_price_bounds' ) ? ridgeline_price_bounds( $term ) : null;
$has_min  = isset( $_GET['min_price'] ) && '' !== trim( (string) wp_unslash( $_GET['min_price'] ) ) && is_numeric( $_GET['min_price'] );
$has_max  = isset( $_GET['max_price'] ) && '' !== trim( (string) wp_unslash( $_GET['max_price'] ) ) && is_numeric( $_GET['max_price'] );
$currency = function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) : '$';
// phpcs:enable
?>
<aside class="rdg-filters" id="rdg-filters" aria-label="Filters" data-rdg-filters>
	<div class="rdg-filters__backdrop" data-rdg-filters-close></div>
	<form class="rdg-filters__panel" method="get" action="<?php echo esc_url( $action ); ?>" data-rdg-filter-form>
		<div class="rdg-filters__head">
			<h2 class="rdg-h3">Filters</h2>
			<button type="button" class="rdg-iconbtn" data-rdg-filters-close><?php echo ridgeline_icon( 'close', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text">Close filters</span></button>
		</div>
		<?php if ( is_search() ) : ?>
			<input type="hidden" name="s" value="<?php echo esc_attr( get_search_query() ); ?>">
			<input type="hidden" name="post_type" value="product">
		<?php endif; ?>
		<?php if ( isset( $_GET['orderby'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<input type="hidden" name="orderby" value="<?php echo esc_attr( sanitize_key( wp_unslash( $_GET['orderby'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?>">
		<?php endif; ?>

		<div class="rdg-filters__body">
			<?php
			foreach ( $groups as $index => $group ) :
				$selected = isset( $chosen[ $group['key'] ] ) ? $chosen[ $group['key'] ] : ( isset( $attrs[ $group['key'] ] ) ? $attrs[ $group['key'] ] : array() );
				$long     = count( $group['options'] ) > 6;
				?>
				<fieldset class="rdg-facet<?php echo $long ? ' is-long' : ''; ?>">
					<legend class="rdg-facet__title"><?php echo esc_html( $group['title'] ); ?></legend>
					<ul class="rdg-facet__list">
						<?php foreach ( $group['options'] as $i => $option ) : ?>
							<li<?php echo ( $long && $i >= 6 && ! in_array( $option[0], $selected, true ) ) ? ' data-rdg-more hidden' : ''; ?>>
								<label class="rdg-check">
									<input type="checkbox" name="<?php echo esc_attr( $group['name'] ); ?>" value="<?php echo esc_attr( $option[0] ); ?>"<?php checked( in_array( $option[0], $selected, true ) ); ?>>
									<span class="rdg-check__box" aria-hidden="true"></span>
									<span class="rdg-check__label"><?php echo esc_html( $option[1] ); ?></span>
									<?php if ( null !== $option[2] ) : ?>
										<span class="rdg-facet__count"><?php echo (int) $option[2]; ?></span>
									<?php endif; ?>
								</label>
							</li>
						<?php endforeach; ?>
					</ul>
					<?php if ( $long ) : ?>
						<button type="button" class="rdg-link rdg-facet__more" data-rdg-facet-more aria-expanded="false">Show all <?php echo (int) count( $group['options'] ); ?></button>
					<?php endif; ?>
				</fieldset>
				<?php
				if ( 'fstock' === $group['key'] && $bounds ) :
					$range_min = $bounds['min'];
					$range_max = $bounds['max'];
					// phpcs:disable WordPress.Security.NonceVerification
					$cur_min = $has_min ? max( $range_min, min( $range_max, (int) floor( (float) $_GET['min_price'] ) ) ) : $range_min;
					$cur_max = $has_max ? max( $cur_min, min( $range_max, (int) ceil( (float) $_GET['max_price'] ) ) ) : $range_max;
					// phpcs:enable
					$span       = max( 1, $range_max - $range_min );
					$fill_left  = ( ( $cur_min - $range_min ) / $span ) * 100;
					$fill_width = ( ( $cur_max - $cur_min ) / $span ) * 100;
					?>
					<fieldset class="rdg-facet">
						<legend class="rdg-facet__title">Price</legend>
						<div class="rdg-price-slider" data-rdg-price-slider data-min="<?php echo (int) $range_min; ?>" data-max="<?php echo (int) $range_max; ?>" data-currency="<?php echo esc_attr( $currency ); ?>">
							<div class="rdg-price-slider__values">
								<span data-rdg-price-min-out><?php echo esc_html( $currency . number_format_i18n( $cur_min ) ); ?></span>
								<span class="rdg-price-slider__sep" aria-hidden="true">–</span>
								<span data-rdg-price-max-out><?php echo esc_html( $currency . number_format_i18n( $cur_max ) ); ?></span>
							</div>
							<div class="rdg-price-slider__track">
								<div class="rdg-price-slider__fill" data-rdg-price-fill style="left:<?php echo esc_attr( $fill_left ); ?>%;width:<?php echo esc_attr( $fill_width ); ?>%;"></div>
								<input id="rdg-min-price" class="rdg-price-slider__input" type="range" name="min_price" min="<?php echo (int) $range_min; ?>" max="<?php echo (int) $range_max; ?>" step="1" value="<?php echo (int) $cur_min; ?>" aria-label="Minimum price" data-rdg-price-min>
								<input id="rdg-max-price" class="rdg-price-slider__input" type="range" name="max_price" min="<?php echo (int) $range_min; ?>" max="<?php echo (int) $range_max; ?>" step="1" value="<?php echo (int) $cur_max; ?>" aria-label="Maximum price" data-rdg-price-max>
							</div>
						</div>
						<button type="submit" class="rdg-btn rdg-btn--outline rdg-btn--block">Apply price</button>
					</fieldset>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>

		<div class="rdg-filters__foot">
			<a class="rdg-btn rdg-btn--ghost" href="<?php echo esc_url( is_search() ? add_query_arg( array( 's' => get_search_query(), 'post_type' => 'product' ), $action ) : $action ); ?>">Clear all</a>
			<button type="submit" class="rdg-btn rdg-btn--brand">Show <?php echo esc_html( number_format_i18n( $total ) ); ?> results</button>
		</div>
	</form>
</aside>
