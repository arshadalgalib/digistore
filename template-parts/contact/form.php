<?php
/**
 * Contact page — form + info rail section.
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$on        = (bool) digistore_contact_get( 'form_enable' );
$rail_on   = (bool) digistore_contact_get( 'show_rail' );
$faq_on    = (bool) digistore_contact_get( 'show_faq' );
$faq_url   = $faq_on ? '#faq' : home_url( '/#faq' );

$wa_on = function_exists( 'digistore_wa_get' )
	&& digistore_wa_get( 'enable' )
	&& digistore_wa_get( 'show_contact' )
	&& '' !== ( function_exists( 'digistore_wa_phone_digits' ) ? digistore_wa_phone_digits() : '' );

$pre  = digistore_contact_prefill();
$subs = digistore_contact_subjects();
$cap  = ( $on && digistore_contact_get( 'captcha_enable' ) ) ? digistore_contact_captcha_issue() : null;
$sel  = ! empty( $pre['subject'] ) && isset( $subs[ $pre['subject'] ] ) ? $pre['subject'] : ( isset( $subs['general'] ) ? 'general' : array_key_first( $subs ) );
$wa   = digistore_contact_wa_url( $sel );

$privacy_url = (string) digistore_contact_get( 'privacy_url' );
if ( '' === $privacy_url || '#' === $privacy_url ) {
	$privacy_url = function_exists( 'get_privacy_policy_url' ) ? (string) get_privacy_policy_url() : '';
}
if ( '' === $privacy_url ) {
	$privacy_url = home_url( '/privacy-policy/' );
}
$consent_label = str_replace( '{privacy_url}', esc_url( $privacy_url ), (string) digistore_contact_get( 'privacy_text' ) );
?>
<section class="sec contact-sec" id="contactForm">
	<div class="wrap">
		<header class="sec-head sec-head--center rv">
			<span class="eyebrow"><i class="fa-solid fa-paper-plane"></i> <?php echo esc_html( (string) digistore_contact_get( 'form_eyebrow' ) ); ?></span>
			<h2><?php echo wp_kses_post( (string) digistore_contact_get( 'form_title' ) ); ?></h2>
			<p class="lead"><?php echo wp_kses_post( str_replace( '{reply_time}', esc_html( (string) digistore_contact_get( 'reply_time' ) ), (string) digistore_contact_get( 'form_note' ) ) ); ?></p>
		</header>

		<div class="contact-grid<?php echo $rail_on ? '' : ' contact-grid--single'; ?> rv">
			<div class="formcard" id="formcard">
				<?php if ( ! $on ) : ?>
					<div class="form-off">
						<div class="form-off__i"><i class="fa-regular fa-circle-pause"></i></div>
						<h3><?php esc_html_e( 'The form is currently paused', 'digistore' ); ?></h3>
						<p>
							<?php
							$mail_to = (string) digistore_contact_get( 'mail_to' );
							if ( '' === $mail_to ) {
								$mail_to = (string) get_option( 'admin_email' );
							}
							/* translators: %s: support e-mail address. */
							printf( esc_html__( 'We are not accepting messages through this form right now. You can still reach us at %s — we reply within %s.', 'digistore' ), '<b>' . esc_html( $mail_to ) . '</b>', esc_html( digistore_contact_get( 'reply_time' ) ) );
							?>
						</p>
						<div class="success-actions">
							<a class="btn" href="<?php echo esc_url( 'mailto:' . $mail_to ); ?>"><i class="fa-regular fa-envelope"></i> <?php esc_html_e( 'E-mail us', 'digistore' ); ?></a>
							<?php if ( $wa_on ) : ?>
								<a class="btn btn--wa" href="<?php echo esc_url( digistore_contact_wa_url( 'general' ) ); ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> <?php echo esc_html( digistore_contact_get( 'wa_label' ) ); ?></a>
							<?php endif; ?>
							<a class="btn btn--ghost" href="<?php echo esc_url( $faq_url ); ?>"><i class="fa-regular fa-circle-question"></i> <?php esc_html_e( 'Browse the FAQ', 'digistore' ); ?></a>
						</div>
					</div>
				<?php else : ?>
				<form id="cform" method="post" novalidate>
					<input type="hidden" name="action" value="digistore_contact_submit">
					<?php wp_nonce_field( 'digistore_contact', 'nonce', false ); ?>
					<input type="hidden" id="subject" name="subject" value="<?php echo esc_attr( (string) $sel ); ?>">
					<input type="hidden" name="page_url" id="pageUrl" value="<?php echo esc_url( home_url( add_query_arg( null, null ) ) ); ?>">
					<input type="text" class="ohnohoney" name="website" id="hp_website" value="" tabindex="-1" autocomplete="off" aria-hidden="true">
					<input type="hidden" name="_ts" id="hp_ts" value="">
					<?php
					$ds_srv_ts  = time();
					$ds_srv_sig = hash_hmac( 'sha256', (string) $ds_srv_ts, wp_salt( 'nonce' ) );
					?>
					<input type="hidden" name="_ts_srv" value="<?php echo esc_attr( (string) $ds_srv_ts ); ?>">
					<input type="hidden" name="_ts_sig" value="<?php echo esc_attr( $ds_srv_sig ); ?>">

		<?php
		$orders_opts = array();
		foreach ( (array) $pre['orders'] as $o ) {
			if ( isset( $o['id'] ) ) {
				$orders_opts[ (int) $o['id'] ] = (string) $o['label'];
			}
		}
		$has_orders    = ! empty( $orders_opts );
		$has_products  = ! empty( $pre['products'] );
		$order_ref_val = (string) ( $pre['order_ref'] ?? '' );
		$msg_val       = (string) ( $pre['message'] ?? '' );
		?>
					<div class="row2">
						<div class="field">
							<label for="fname"><?php esc_html_e( 'First name', 'digistore' ); ?> <span class="req">*</span></label>
							<input type="text" id="fname" name="first_name" value="<?php echo esc_attr( $pre['first'] ); ?>" placeholder="<?php echo esc_attr( (string) digistore_contact_get( 'ph_first' ) ); ?>" autocomplete="given-name" required>
							<span class="errtxt" id="fnameErr"></span>
						</div>
						<div class="field">
							<label for="lname"><?php esc_html_e( 'Last name', 'digistore' ); ?> <span class="req">*</span></label>
							<input type="text" id="lname" name="last_name" value="<?php echo esc_attr( $pre['last'] ); ?>" placeholder="<?php echo esc_attr( (string) digistore_contact_get( 'ph_last' ) ); ?>" autocomplete="family-name" required>
							<span class="errtxt" id="lnameErr"></span>
						</div>
					</div>

					<div class="row2">
						<div class="field">
							<label for="email"><?php esc_html_e( 'E-mail', 'digistore' ); ?> <span class="req">*</span></label>
							<input type="email" id="email" name="email" value="<?php echo esc_attr( $pre['email'] ); ?>" placeholder="<?php echo esc_attr( (string) digistore_contact_get( 'ph_email' ) ); ?>" autocomplete="email" required>
							<span class="errtxt" id="emailErr"></span>
						</div>
						<div class="field">
							<label for="phone"><?php esc_html_e( 'Phone (optional)', 'digistore' ); ?></label>
							<input type="tel" id="phone" name="phone" value="<?php echo esc_attr( $pre['phone'] ); ?>" placeholder="<?php echo esc_attr( (string) digistore_contact_get( 'ph_phone' ) ); ?>" autocomplete="tel">
							<span class="errtxt" id="phoneErr"></span>
						</div>
					</div>

					<div class="field" id="subPills">
						<label id="subLabel"><?php echo esc_html( (string) digistore_contact_get( 'subject_label' ) ); ?> <span class="req">*</span></label>
						<div class="sub-pills" role="group" aria-labelledby="subLabel">
							<?php foreach ( $subs as $slug => $sub ) : ?>
								<button type="button" class="sub-pill<?php echo $sel === $slug ? ' on' : ''; ?>" data-sub="<?php echo esc_attr( $slug ); ?>" aria-pressed="<?php echo $sel === $slug ? 'true' : 'false'; ?>">
									<i class="<?php echo esc_attr( $sub['icon'] ); ?>"></i> <span><?php echo esc_html( $sub['label'] ); ?></span><?php if ( function_exists( 'digistore_contact_subject_is_ticket' ) && digistore_contact_subject_is_ticket( $slug ) ) : ?><em class="sub-ticket-badge"><?php esc_html_e( 'Ticket', 'digistore' ); ?></em><?php endif; ?>
								</button>
							<?php endforeach; ?>
						</div>
						<span class="errtxt" id="subjectErr"></span>
					</div>

					<?php if ( $has_orders || $has_products ) : ?>
					<div class="row2">
						<?php if ( $has_orders ) : ?>
						<div class="field">
							<label for="order_id"><?php echo esc_html( (string) digistore_contact_get( 'lbl_orders' ) ); ?></label>
							<select id="order_id" name="order_id">
								<option value=""><?php esc_html_e( 'No order', 'digistore' ); ?></option>
								<?php foreach ( $orders_opts as $oid => $oname ) : ?>
									<option value="<?php echo esc_attr( $oid ); ?>"<?php selected( (string) $pre['order_id'], (string) $oid ); ?>><?php echo esc_html( $oname ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<?php endif; ?>
						<?php if ( $has_products ) : ?>
						<div class="field">
							<label for="product_id"><?php echo esc_html( (string) digistore_contact_get( 'lbl_products' ) ); ?></label>
							<select id="product_id" name="product_id">
								<option value=""><?php esc_html_e( 'General question', 'digistore' ); ?></option>
								<?php foreach ( $pre['products'] as $pid => $pname ) : ?>
									<option value="<?php echo esc_attr( $pid ); ?>"<?php selected( (string) $pre['product_id'], (string) $pid ); ?>><?php echo esc_html( $pname ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<?php endif; ?>
					</div>
					<?php endif; ?>

					<div class="field">
						<label for="orderRef"><?php echo esc_html( (string) digistore_contact_get( 'lbl_ref' ) ); ?></label>
						<input type="text" id="orderRef" name="order_ref" value="<?php echo esc_attr( $order_ref_val ); ?>" placeholder="<?php echo esc_attr( (string) digistore_contact_get( 'ph_order' ) ); ?>">
						<span class="hint"><?php echo esc_html( (string) digistore_contact_get( 'ref_hint' ) ); ?></span>
					</div>

					<div class="field">
						<label for="message"><?php esc_html_e( 'Message', 'digistore' ); ?> <span class="req">*</span></label>
						<textarea id="message" name="message" rows="6" maxlength="<?php echo esc_attr( (string) digistore_contact_get( 'msg_max' ) ); ?>" placeholder="<?php echo esc_attr( (string) digistore_contact_get( 'ph_msg' ) ); ?>" required><?php echo esc_textarea( $msg_val ); ?></textarea>
						<div class="fmeta">
							<span class="errtxt" id="messageErr"></span>
							<span class="hint hint--count" id="charCount"><?php echo esc_html( str_replace( array( '{count}', '{max}' ), array( '0', (string) digistore_contact_get( 'msg_max' ) ), (string) digistore_contact_get( 'counter_fmt' ) ) ); ?></span>
						</div>
					</div>

					<?php if ( $cap ) : ?>
					<div class="captcha-box" id="captchaBox">
						<div class="capq">
							<span id="capA"><?php echo esc_html( (string) $cap['a'] ); ?></span>
							<i class="fa-solid fa-plus"></i>
							<span id="capB"><?php echo esc_html( (string) $cap['b'] ); ?></span>
							<i class="fa-solid fa-equals"></i>
							<input type="text" id="captchaAns" name="captcha" inputmode="numeric" autocomplete="off" placeholder="<?php esc_attr_e( 'Answer', 'digistore' ); ?>" required aria-describedby="captchaErr">
							<input type="hidden" id="captcha_token" name="captcha_token" value="<?php echo esc_attr( (string) $cap['token'] ); ?>">
							<button type="button" class="caprefresh" id="refreshCap" aria-label="<?php esc_attr_e( 'New question', 'digistore' ); ?>" title="<?php esc_attr_e( 'New question', 'digistore' ); ?>"><i class="fa-solid fa-rotate"></i></button>
						</div>
						<span class="errtxt" id="captchaErr"></span>
					</div>
					<?php endif; ?>

					<div class="field">
						<label class="c-check" for="agreePrivacy">
							<input type="checkbox" id="agreePrivacy" name="privacy" value="1" required>
							<span><?php echo wp_kses_post( $consent_label ); ?></span>
						</label>
						<span class="errtxt" id="privacyErr"></span>
					</div>

					<div class="progress" id="progress" hidden><div id="progressBar"></div></div>

					<div class="form-actions">
						<button type="submit" class="btn btn--lg" id="submitBtn">
							<span><?php echo esc_html( (string) digistore_contact_get( 'submit_text' ) ); ?></span>
							<i class="fa-solid fa-paper-plane"></i>
						</button>
						<?php if ( $wa_on ) : ?>
							<a class="btn btn--wa btn--lg" id="cWa" href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener">
								<i class="fa-brands fa-whatsapp"></i>
								<span><?php echo esc_html( (string) digistore_contact_get( 'wa_label' ) ); ?></span>
							</a>
						<?php endif; ?>
					</div>

					<p class="sec-note"><i class="fa-solid fa-lock"></i> <?php echo esc_html( str_replace( '{reply_time}', (string) digistore_contact_get( 'reply_time' ), (string) digistore_contact_get( 'security_note' ) ) ); ?></p>
				</form>
				<?php endif; ?>
			</div>

			<?php if ( $rail_on ) : ?>
				<aside class="info-rail" id="contact"><?php get_template_part( 'template-parts/contact/rail' ); ?></aside>
			<?php endif; ?>
		</div>
	</div>
</section>
