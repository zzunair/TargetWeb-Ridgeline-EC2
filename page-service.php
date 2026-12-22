<?php
/**
 * Service page (slug "service"): service list and request form.
 *
 * @package RIDGELINE
 */

get_header();
$services = ridgeline_rows( ridgeline_mod( 'service_list' ) );
$cats     = function_exists( 'ridgeline_top_categories' ) ? ridgeline_top_categories( 12 ) : array();

// Catalog products tagged Service or Services replace the sample service list.
$service_items = function_exists( 'ridgeline_service_catalog_items' ) ? ridgeline_service_catalog_items() : array();
$crm_on        = ! empty( $service_items ) && function_exists( 'ridgeline_crm_enabled' ) && ridgeline_crm_enabled();
?>
<main id="primary" class="rdg-page rdg-service">
	<?php ridgeline_breadcrumb(); ?>
	<div class="rdg-wrap">
		<header class="rdg-page__head">
			<h1 class="rdg-h1"><?php echo esc_html( ridgeline_mod( 'service_heading' ) ); ?></h1>
			<p class="rdg-lead"><?php echo esc_html( ridgeline_mod( 'service_intro' ) ); ?></p>
		</header>

		<?php if ( $service_items ) : ?>
			<ul class="rdg-services rdg-services--catalog">
				<?php foreach ( $service_items as $item ) : ?>
					<li class="rdg-service-card">
						<h2 class="rdg-h3"><?php echo esc_html( $item['title'] ); ?></h2>
						<?php if ( '' !== $item['price'] ) : ?>
							<p class="rdg-service-card__price"><?php echo esc_html( $item['price'] ); ?></p>
						<?php endif; ?>
						<?php if ( '' !== $item['short'] ) : ?>
							<p class="rdg-service-card__text"><?php echo esc_html( $item['short'] ); ?></p>
						<?php endif; ?>
						<div class="rdg-service-card__actions">
							<?php if ( $crm_on ) : ?>
								<div id="rdg-svc-full-<?php echo absint( $item['id'] ); ?>" hidden><?php echo $item['full']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized with wp_kses_post() when built. ?></div>
								<button type="button" class="rdg-btn rdg-btn--brand" data-tw-crm-open data-product-id="<?php echo absint( $item['id'] ); ?>" data-product="<?php echo esc_attr( $item['title'] ); ?>" data-crm-title="<?php echo esc_attr( $item['title'] ); ?>" data-crm-price="<?php echo esc_attr( $item['price'] ); ?>" data-crm-full="rdg-svc-full-<?php echo absint( $item['id'] ); ?>">Contact us</button>
							<?php else : ?>
								<a class="rdg-btn rdg-btn--brand" href="<?php echo esc_url( add_query_arg( 'product', rawurlencode( $item['title'] ), ridgeline_url( '/contact/' ) ) ); ?>">Contact us</a>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php elseif ( $services ) : ?>
			<ul class="rdg-services">
				<?php foreach ( $services as $row ) : ?>
					<li class="rdg-service-card">
						<h2 class="rdg-h3"><?php echo esc_html( $row[0] ); ?></h2>
						<?php if ( ! empty( $row[1] ) ) : ?>
							<p class="rdg-service-card__price"><?php echo esc_html( $row[1] ); ?></p>
						<?php endif; ?>
						<?php if ( ! empty( $row[2] ) ) : ?>
							<p><?php echo esc_html( $row[2] ); ?></p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<section class="rdg-section" aria-labelledby="rdg-service-form-title">
			<h2 id="rdg-service-form-title" class="rdg-h2">Request service</h2>
			<form class="rdg-form" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-rdg-form novalidate>
				<input type="hidden" name="action" value="ridgeline_form">
				<?php ridgeline_form_hidden( 'service' ); ?>
				<div class="rdg-form__alert" role="alert" data-rdg-form-alert hidden></div>
				<div class="rdg-form__row">
					<div class="rdg-field"><label for="s-first">First name <span aria-hidden="true">*</span></label><input id="s-first" name="first_name" required autocomplete="given-name"></div>
					<div class="rdg-field"><label for="s-last">Last name <span aria-hidden="true">*</span></label><input id="s-last" name="last_name" required autocomplete="family-name"></div>
				</div>
				<div class="rdg-form__row">
					<div class="rdg-field"><label for="s-email">Email <span aria-hidden="true">*</span></label><input id="s-email" type="email" name="email" required autocomplete="email"></div>
					<div class="rdg-field"><label for="s-phone">Phone <span aria-hidden="true">*</span></label><input id="s-phone" type="tel" name="phone" required autocomplete="tel"></div>
				</div>
				<div class="rdg-form__row">
					<div class="rdg-field">
						<label for="s-equipment">Equipment type <span aria-hidden="true">*</span></label>
						<select id="s-equipment" name="equipment" class="rdg-select" required>
							<option value="">Choose…</option>
							<?php foreach ( $cats as $term ) : ?>
								<option><?php echo esc_html( $term->name ); ?></option>
							<?php endforeach; ?>
							<option>Other</option>
						</select>
					</div>
					<div class="rdg-field"><label for="s-brand">Brand &amp; model</label><input id="s-brand" name="brand"></div>
				</div>
				<div class="rdg-form__row">
					<div class="rdg-field">
						<label for="s-service">Service needed</label>
						<select id="s-service" name="service" class="rdg-select">
							<option value="">Not sure</option>
							<?php if ( $service_items ) : ?>
								<?php foreach ( $service_items as $item ) : ?>
									<option><?php echo esc_html( $item['title'] ); ?></option>
								<?php endforeach; ?>
							<?php else : ?>
								<?php foreach ( $services as $row ) : ?>
									<option><?php echo esc_html( $row[0] ); ?></option>
								<?php endforeach; ?>
							<?php endif; ?>
						</select>
					</div>
					<div class="rdg-field"><label for="s-date">Preferred drop-off date</label><input id="s-date" type="date" name="date" min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"></div>
				</div>
				<label class="rdg-check">
					<input type="checkbox" name="pickup" value="Yes">
					<span class="rdg-check__box" aria-hidden="true"></span>
					<span class="rdg-check__label">I’d like pickup and delivery (within 25 miles)</span>
				</label>
				<div class="rdg-field"><label for="s-message">Describe the problem <span aria-hidden="true">*</span></label><textarea id="s-message" name="message" rows="5" required></textarea></div>
				<button type="submit" class="rdg-btn rdg-btn--brand rdg-btn--lg">Send request</button>
			</form>
		</section>

		<?php
		while ( have_posts() ) :
			the_post();
			if ( get_the_content() ) {
				echo '<div class="rdg-prose rdg-section">';
				the_content();
				echo '</div>';
			}
		endwhile;
		?>
	</div>
</main>
<?php
if ( $crm_on ) {
	ridgeline_service_crm_popup();
}
get_footer();
