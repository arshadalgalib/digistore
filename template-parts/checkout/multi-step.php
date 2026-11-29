<?php
/**
 * Template part: Multi-Step Checkout Form
 *
 * @package DigiStore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$current_user = wp_get_current_user();
?>
<div class="checkout__form">

	<!-- STEP 1: CONTACT & BILLING -->
	<div class="step-panel active" data-step="1">
		<h2><?php esc_html_e( 'Contact information', 'digistore' ); ?></h2>
		<p class="muted" style="margin-bottom:20px"><?php esc_html_e( 'We will send your order confirmation and download links here.', 'digistore' ); ?></p>

		<div class="form-group">
			<label for="email"><?php esc_html_e( 'Email address *', 'digistore' ); ?></label>
			<input type="email" id="email" class="input" placeholder="you@company.com" required value="<?php echo esc_attr( $current_user->exists() ? $current_user->user_email : '' ); ?>">
			<span class="err-msg" id="emailErr"><?php esc_html_e( 'Please enter a valid email address.', 'digistore' ); ?></span>
		</div>

		<h2 style="margin-top:32px"><?php esc_html_e( 'Billing address', 'digistore' ); ?></h2>

		<div class="form-row">
			<div class="form-group">
				<label for="fname"><?php esc_html_e( 'First name *', 'digistore' ); ?></label>
				<input type="text" id="fname" class="input" placeholder="John" required value="<?php echo esc_attr( $current_user->exists() ? $current_user->first_name : '' ); ?>">
			</div>
			<div class="form-group">
				<label for="lname"><?php esc_html_e( 'Last name *', 'digistore' ); ?></label>
				<input type="text" id="lname" class="input" placeholder="Doe" required value="<?php echo esc_attr( $current_user->exists() ? $current_user->last_name : '' ); ?>">
			</div>
		</div>

		<div class="form-group">
			<label for="country"><?php esc_html_e( 'Country / Region *', 'digistore' ); ?></label>
			<select id="country" class="input">
				<option value="US">United States</option>
				<option value="GB">United Kingdom</option>
				<option value="CA">Canada</option>
				<option value="AU">Australia</option>
				<option value="DE">Germany</option>
				<option value="FR">France</option>
				<option value="ES">Spain</option>
				<option value="JP">Japan</option>
				<option value="IN">India</option>
				<option value="BD">Bangladesh</option>
				<option value="OTHER">Other Country</option>
			</select>
		</div>

		<div class="step-nav">
			<div></div>
			<button type="button" class="btn btn--brand btn--lg" id="btnStep1Next">
				<?php esc_html_e( 'Continue to payment', 'digistore' ); ?> <i class="fa-solid fa-arrow-right"></i>
			</button>
		</div>
	</div>

	<!-- STEP 2: PAYMENT METHOD -->
	<div class="step-panel" data-step="2">
		<h2><?php esc_html_e( 'Payment method', 'digistore' ); ?></h2>
		<p class="muted" style="margin-bottom:20px"><?php esc_html_e( 'All transactions are encrypted with 256-bit SSL technology.', 'digistore' ); ?></p>

		<div class="pay-methods">
			<label class="pay-method active">
				<input type="radio" name="payment" value="card" checked>
				<div class="pay-method__info">
					<i class="fa-solid fa-credit-card"></i>
					<div>
						<b><?php esc_html_e( 'Credit or Debit Card', 'digistore' ); ?></b>
						<small>Visa, Mastercard, Amex, Discover</small>
					</div>
				</div>
			</label>

			<label class="pay-method">
				<input type="radio" name="payment" value="paypal">
				<div class="pay-method__info">
					<i class="fa-brands fa-paypal" style="color:#0079C1"></i>
					<div>
						<b><?php esc_html_e( 'PayPal', 'digistore' ); ?></b>
						<small>Fast and secure checkout via PayPal</small>
					</div>
				</div>
			</label>

			<label class="pay-method">
				<input type="radio" name="payment" value="crypto">
				<div class="pay-method__info">
					<i class="fa-brands fa-bitcoin" style="color:#F7931A"></i>
					<div>
						<b><?php esc_html_e( 'Cryptocurrency', 'digistore' ); ?></b>
						<small>USDT, USDC, BTC, ETH</small>
					</div>
				</div>
			</label>
		</div>

		<!-- Card Inputs & Visual Card Graphic -->
		<div id="cardDetails" style="margin-top:24px">
			<div class="card-visual">
				<div class="card-visual__chip"></div>
				<i class="fa-solid fa-credit-card card-visual__logo" id="vCardIcon"></i>
				<div class="card-visual__num" id="vCardNum">•••• •••• •••• ••••</div>
				<div class="card-visual__ft">
					<div>
						<small>CARDHOLDER</small>
						<b id="vCardName">YOUR NAME</b>
					</div>
					<div>
						<small>EXPIRES</small>
						<b id="vCardExp">MM/YY</b>
					</div>
				</div>
			</div>

			<div class="form-group" style="margin-top:20px">
				<label for="cardNum"><?php esc_html_e( 'Card number', 'digistore' ); ?></label>
				<input type="text" id="cardNum" class="input" placeholder="4242 4242 4242 4242" maxlength="19">
			</div>

			<div class="form-row">
				<div class="form-group">
					<label for="cardExp"><?php esc_html_e( 'Expiration (MM/YY)', 'digistore' ); ?></label>
					<input type="text" id="cardExp" class="input" placeholder="MM/YY" maxlength="5">
				</div>
				<div class="form-group">
					<label for="cardCvc"><?php esc_html_e( 'CVC / CVV', 'digistore' ); ?></label>
					<input type="text" id="cardCvc" class="input" placeholder="123" maxlength="4">
				</div>
			</div>

			<div class="form-group">
				<label for="cardName"><?php esc_html_e( 'Name on card', 'digistore' ); ?></label>
				<input type="text" id="cardName" class="input" placeholder="John Doe">
			</div>
		</div>

		<div class="step-nav">
			<button type="button" class="btn btn--ghost" id="btnStep2Back">
				<i class="fa-solid fa-arrow-left"></i> <?php esc_html_e( 'Back', 'digistore' ); ?>
			</button>
			<button type="button" class="btn btn--brand btn--lg" id="btnStep2Next">
				<?php esc_html_e( 'Review order', 'digistore' ); ?> <i class="fa-solid fa-arrow-right"></i>
			</button>
		</div>
	</div>

	<!-- STEP 3: REVIEW & COMPLETE -->
	<div class="step-panel" data-step="3">
		<h2><?php esc_html_e( 'Review your order', 'digistore' ); ?></h2>
		<p class="muted" style="margin-bottom:20px"><?php esc_html_e( 'Please confirm your details before completing payment.', 'digistore' ); ?></p>

		<div class="review-box" style="background:var(--surface-2);padding:24px;border-radius:var(--r-lg);border:1px solid var(--line);margin-bottom:24px">
			<div style="display:flex;justify-content:space-between;margin-bottom:12px">
				<span><b><?php esc_html_e( 'Delivery email:', 'digistore' ); ?></b></span>
				<span id="revEmail">you@company.com</span>
			</div>
			<div style="display:flex;justify-content:space-between;margin-bottom:12px">
				<span><b><?php esc_html_e( 'Payment via:', 'digistore' ); ?></b></span>
				<span id="revMethod">Credit Card</span>
			</div>
			<div style="display:flex;justify-content:space-between">
				<span><b><?php esc_html_e( 'Total payable:', 'digistore' ); ?></b></span>
				<strong id="revTotal" style="color:var(--brand-600);font-size:1.15rem">৳49</strong>
			</div>
		</div>

		<label style="display:flex;gap:10px;align-items:flex-start;font-size:.9rem;color:var(--text-2);margin-bottom:24px;cursor:pointer">
			<input type="checkbox" checked required style="margin-top:4px">
			<span><?php esc_html_e( 'I agree to the Terms of Service and acknowledge that digital downloads are accessible immediately upon order completion.', 'digistore' ); ?></span>
		</label>

		<div class="step-nav">
			<button type="button" class="btn btn--ghost" id="btnStep3Back">
				<i class="fa-solid fa-arrow-left"></i> <?php esc_html_e( 'Back', 'digistore' ); ?>
			</button>
			<button type="button" class="btn btn--brand btn--lg" id="btnPlaceOrder">
				<i class="fa-solid fa-lock"></i> <?php esc_html_e( 'Complete order & download', 'digistore' ); ?>
			</button>
		</div>
	</div>

	<!-- STEP 4: SUCCESS / THANK YOU -->
	<div class="step-panel" data-step="4">
		<div class="thank-you" style="text-align:center;padding:32px 16px">
			<div class="thank-you__ico" style="width:72px;height:72px;border-radius:50%;background:var(--mint-50);color:var(--mint-500);display:inline-flex;align-items:center;justify-content:center;font-size:2rem;margin-bottom:20px">
				<i class="fa-solid fa-check"></i>
			</div>
			<h1><?php esc_html_e( 'Thank you for your order!', 'digistore' ); ?></h1>
			<p style="max-width:540px;margin:12px auto 28px;color:var(--text-2)">
				<?php esc_html_e( 'Your payment was processed securely. A receipt and download links have been sent to your email.', 'digistore' ); ?>
			</p>

			<div style="background:var(--surface-2);padding:24px;border-radius:var(--r-lg);border:1px solid var(--line);max-width:560px;margin:0 auto 32px;text-align:left">
				<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
					<h4><?php esc_html_e( 'Your Downloads', 'digistore' ); ?></h4>
					<span class="badge badge--mint"><?php esc_html_e( 'Ready', 'digistore' ); ?></span>
				</div>
				<p style="margin-bottom:16px;color:var(--text-2)"><?php esc_html_e( 'Your files are ready in your account. Download anytime, on any device.', 'digistore' ); ?></p>
				<?php
				$dl_base = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
				$dl_url  = add_query_arg( array( 'acc' => 'downloads' ), $dl_base );
				?>
				<a href="<?php echo esc_url( $dl_url ); ?>" class="btn btn--brand btn--block">
					<i class="fa-solid fa-download"></i> <?php esc_html_e( 'Go to My Downloads', 'digistore' ); ?>
				</a>
			</div>

			<a href="<?php echo esc_url( home_url( '/my-account/' ) ); ?>" class="btn btn--ghost">
				<i class="fa-solid fa-user"></i> <?php esc_html_e( 'Go to My Account', 'digistore' ); ?>
			</a>
		</div>
	</div>

</div>
