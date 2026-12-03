<?php
/**
 * Quote form markup. All dynamic output is escaped here, at the point of output.
 *
 * @package IPF_Quote
 *
 * @var array<string, mixed> $view Prepared by Shortcode::render().
 */

namespace IPF_Quote;

defined( 'ABSPATH' ) || exit;

$uid = $view['uid'];
?>
<section id="<?php echo esc_attr( $view['anchor'] ); ?>" class="ipf-quote" aria-labelledby="<?php echo esc_attr( $uid ); ?>-title">
	<h2 id="<?php echo esc_attr( $uid ); ?>-title" class="ipf-quote__title"><?php esc_html_e( 'Kérjen ajánlatot', 'ipf-quote' ); ?></h2>
	<p class="ipf-quote__lead"><?php esc_html_e( 'Nem kell ismernie a fólia vastagságát – néhány egyszerű kérdés alapján kollégánk javasolja a megfelelő fóliát.', 'ipf-quote' ); ?></p>

	<form class="ipf-quote__form" novalidate data-ipf-config="<?php echo esc_attr( wp_json_encode( $view['config'] ) ); ?>">
		<p class="ipf-quote__product">
			<?php esc_html_e( 'Termék:', 'ipf-quote' ); ?> <strong><?php echo esc_html( $view['product'] ); ?></strong>
		</p>

		<input type="hidden" name="product" value="<?php echo esc_attr( $view['product'] ); ?>">
		<input type="hidden" name="variants" value="<?php echo esc_attr( $view['variants_csv'] ); ?>">
		<input type="hidden" name="sig" value="<?php echo esc_attr( $view['signature'] ); ?>">
		<input type="hidden" name="ipf_nonce" value="<?php echo esc_attr( $view['nonce'] ); ?>">

		<div class="ipf-quote__hp" aria-hidden="true">
			<label for="<?php echo esc_attr( $uid ); ?>-website"><?php esc_html_e( 'Weboldal (hagyja üresen)', 'ipf-quote' ); ?></label>
			<input type="text" id="<?php echo esc_attr( $uid ); ?>-website" name="ipf_website" value="" tabindex="-1" autocomplete="off">
		</div>

		<div class="ipf-quote__summary" role="alert" tabindex="-1" hidden></div>

		<?php if ( ! empty( $view['variants'] ) ) : ?>
			<fieldset class="ipf-quote__field ipf-quote__group" data-field="variant">
				<legend><?php esc_html_e( 'Kivitel', 'ipf-quote' ); ?> <span class="ipf-quote__opt"><?php esc_html_e( '(nem kötelező)', 'ipf-quote' ); ?></span></legend>
				<div class="ipf-quote__choices ipf-quote__choices--inline">
					<?php foreach ( $view['variants'] as $slug => $label ) : ?>
						<label class="ipf-quote__choice">
							<input type="radio" name="variant" value="<?php echo esc_attr( $slug ); ?>">
							<span><?php echo esc_html( $label ); ?></span>
						</label>
					<?php endforeach; ?>
					<label class="ipf-quote__choice">
						<input type="radio" name="variant" value="<?php echo esc_attr( Fields::VARIANT_ANY ); ?>" checked>
						<span><?php esc_html_e( 'Nem tudom', 'ipf-quote' ); ?></span>
					</label>
				</div>
				<p class="ipf-quote__error" id="<?php echo esc_attr( $uid ); ?>-variant-error" hidden></p>
			</fieldset>
		<?php endif; ?>

		<fieldset class="ipf-quote__section">
			<legend class="ipf-quote__section-title"><?php esc_html_e( 'Néhány adat a pontos ajánlathoz', 'ipf-quote' ); ?></legend>

			<?php foreach ( $view['business'] as $key => $field ) : ?>
				<?php
				$id       = $uid . '-' . $key;
				$req_text = $field['required'] ? __( '(kötelező)', 'ipf-quote' ) : __( '(nem kötelező)', 'ipf-quote' );
				?>
				<?php if ( 'wrapping' === $key ) : ?>
					<fieldset class="ipf-quote__field ipf-quote__group" data-field="<?php echo esc_attr( $key ); ?>">
						<legend><?php echo esc_html( $field['label'] ); ?> <span class="<?php echo $field['required'] ? 'ipf-quote__req' : 'ipf-quote__opt'; ?>"><?php echo esc_html( $req_text ); ?></span></legend>
						<div class="ipf-quote__choices">
							<?php foreach ( $field['options'] as $value => $label ) : ?>
								<label class="ipf-quote__choice">
									<input type="radio" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>"<?php echo $field['required'] ? ' required' : ''; ?>>
									<span><?php echo esc_html( $label ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
						<?php if ( '' !== $view['manual_url'] ) : ?>
							<p class="ipf-quote__hint ipf-quote__manual" data-ipf-manual aria-live="polite">
								<?php esc_html_e( 'Kézi fóliázáshoz a kézi sztreccsfólia való:', 'ipf-quote' ); ?>
								<a href="<?php echo esc_url( $view['manual_url'] ); ?>"><?php esc_html_e( 'nézze meg a kézi fóliáinkat', 'ipf-quote' ); ?></a>.
								<?php esc_html_e( 'Ha gépet terveznek, küldje el így a kérést, és segítünk választani.', 'ipf-quote' ); ?>
							</p>
						<?php endif; ?>
						<p class="ipf-quote__error" id="<?php echo esc_attr( $id ); ?>-error" hidden></p>
					</fieldset>
				<?php else : ?>
					<div class="ipf-quote__field" data-field="<?php echo esc_attr( $key ); ?>">
						<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?> <span class="<?php echo $field['required'] ? 'ipf-quote__req' : 'ipf-quote__opt'; ?>"><?php echo esc_html( $req_text ); ?></span></label>
						<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>"<?php echo $field['required'] ? ' required' : ''; ?><?php echo empty( $field['help'] ) ? '' : ' aria-describedby="' . esc_attr( $id ) . '-hint"'; ?>>
							<option value=""><?php esc_html_e( 'Válasszon…', 'ipf-quote' ); ?></option>
							<?php foreach ( $field['options'] as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<?php if ( ! empty( $field['help'] ) ) : ?>
							<p class="ipf-quote__hint" id="<?php echo esc_attr( $id ); ?>-hint"><?php echo esc_html( $field['help'] ); ?></p>
						<?php endif; ?>
						<p class="ipf-quote__error" id="<?php echo esc_attr( $id ); ?>-error" hidden></p>
					</div>
				<?php endif; ?>
			<?php endforeach; ?>
		</fieldset>

		<fieldset class="ipf-quote__section">
			<legend class="ipf-quote__section-title"><?php esc_html_e( 'Kapcsolattartó', 'ipf-quote' ); ?></legend>

			<?php foreach ( $view['contact'] as $key => $field ) : ?>
				<?php $id = $uid . '-' . $key; ?>
				<div class="ipf-quote__field" data-field="<?php echo esc_attr( $key ); ?>">
					<label for="<?php echo esc_attr( $id ); ?>">
						<?php echo esc_html( $field['label'] ); ?>
						<span class="<?php echo $field['required'] ? 'ipf-quote__req' : 'ipf-quote__opt'; ?>"><?php echo $field['required'] ? esc_html__( '(kötelező)', 'ipf-quote' ) : esc_html__( '(nem kötelező)', 'ipf-quote' ); ?></span>
					</label>
					<input
						type="<?php echo esc_attr( $field['type'] ); ?>"
						id="<?php echo esc_attr( $id ); ?>"
						name="<?php echo esc_attr( $key ); ?>"
						autocomplete="<?php echo esc_attr( $field['autocomplete'] ); ?>"
						maxlength="<?php echo esc_attr( (string) $field['maxlength'] ); ?>"
						<?php echo $field['required'] ? 'required' : ''; ?>
						<?php echo 'tel' === $field['type'] ? 'inputmode="tel"' : ''; ?>
						<?php echo 'email' === $field['type'] ? 'inputmode="email" spellcheck="false"' : ''; ?>
					>
					<?php if ( 'phone' === $key ) : ?>
						<p class="ipf-quote__hint" id="<?php echo esc_attr( $id ); ?>-hint"><?php esc_html_e( 'Ha megadja, kollégánk telefonon is egyeztet.', 'ipf-quote' ); ?></p>
					<?php endif; ?>
					<p class="ipf-quote__error" id="<?php echo esc_attr( $id ); ?>-error" hidden></p>
				</div>
			<?php endforeach; ?>
		</fieldset>

		<div class="ipf-quote__field ipf-quote__consent" data-field="consent">
			<label class="ipf-quote__choice" for="<?php echo esc_attr( $uid ); ?>-consent">
				<input type="checkbox" id="<?php echo esc_attr( $uid ); ?>-consent" name="consent" value="1" required>
				<span>
					<?php if ( $view['privacy_url'] ) : ?>
						<?php
						printf(
							/* translators: %s: privacy policy link */
							esc_html__( 'Elfogadom az %s (kötelező)', 'ipf-quote' ),
							'<a href="' . esc_url( $view['privacy_url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'adatkezelési tájékoztatót', 'ipf-quote' ) . '</a>'
						);
						?>
					<?php else : ?>
						<?php esc_html_e( 'Elfogadom az adatkezelési tájékoztatót (kötelező)', 'ipf-quote' ); ?>
					<?php endif; ?>
				</span>
			</label>
			<p class="ipf-quote__error" id="<?php echo esc_attr( $uid ); ?>-consent-error" hidden></p>
		</div>

		<button type="submit" class="ipf-quote__submit"><?php esc_html_e( 'Ajánlatot kérek', 'ipf-quote' ); ?></button>
	</form>

	<div class="ipf-quote__success" role="status" aria-live="polite" tabindex="-1" hidden></div>
</section>

<a class="ipf-quote-sticky" href="#<?php echo esc_attr( $view['anchor'] ); ?>"><?php esc_html_e( 'Ajánlatot kérek', 'ipf-quote' ); ?></a>
