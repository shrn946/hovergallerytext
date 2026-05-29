<?php
/**
 * Plugin Name: Hover Text Image Gallery
 * Description: Elementor hover text image gallery widget.
 * Version: 1.0.10
 * Author: Your Name
 * Text Domain: hover-gallery-elementor
 * Requires Plugins: elementor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'TDCL_VERSION' ) ) {
	define( 'TDCL_VERSION', '1.0.10' );
}

function tdcl_missing_elementor_notice() {
	if ( did_action( 'elementor/loaded' ) || class_exists( '\Elementor\Plugin' ) ) {
		return;
	}

	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p>%s</p></div>',
		esc_html__( 'Hover Text Image Gallery requires Elementor to be installed and active. The Hover Gallery widget will appear after Elementor is active.', 'hover-gallery-elementor' )
	);
}

add_action( 'admin_notices', 'tdcl_missing_elementor_notice' );

/* =========================
   CSS
========================= */

function tdcl_register_assets() {

	wp_register_style( 'tdcl-style', false, [], TDCL_VERSION );
	wp_enqueue_style( 'tdcl-style' );

	$css = <<<CSS

@import url('https://fonts.googleapis.com/css?family=Poppins:400,500,600,700,800,900');

.tdcl-wrap *,
.tdcl-wrap *::before,
.tdcl-wrap *::after{
	box-sizing:border-box;
}

.tdcl-wrap{
	position:relative;
	display:block;
	overflow:hidden;
	width:100%;
	max-width:1140px;
	margin:0 auto;
	padding:100px 15px;
}

.tdcl-row{
	display:flex;
	flex-wrap:wrap;
	margin:0 -15px;
}

.tdcl-row:hover .tdcl-col{
	opacity:.1;
}

.tdcl-col{
	position:relative;
	width:100%;
	flex:0 0 50%;
	max-width:50%;
	transition:opacity 250ms linear;
}

.tdcl-row .tdcl-col:hover{
	opacity:1;
}

.tdcl-section{
	position:relative;
	display:block;
	width:100%;
	overflow:hidden;
	cursor:pointer;
	padding:15px;
}

.tdcl-inner{
	position:relative;
	display:block;
	width:100%;
	overflow:hidden;
	border-radius:6px;
	cursor:pointer;
}

.tdcl-inner img{
	display:block;
	width:100%;
	height:auto;
	transition:transform 250ms linear;
}

.tdcl-col:hover .tdcl-inner img{
	transform:scale(1.1) rotate(-3deg);
}

/* BUTTON */

.tdcl-btn-wrap{
	display:flex;
	justify-content:center;
}

.tdcl-btn{
	display:inline-block;
	font-family:'Poppins',sans-serif;
	font-weight:600;
	font-size:14px;
	text-decoration:none;
	color:#1f2029;
	background:#fff;
	padding:10px 24px;
	border-radius:4px;
	transition:all .25s linear;
}

.tdcl-btn:hover{
	background:#1f2029;
	color:#fff;
}

/* GLOBAL HOVER TEXT */

.tdcl-hover-text{
	position:fixed;
	top:0;
	left:0;
	width:100%;
	height:100%;
	overflow:hidden;
	z-index:100;
	pointer-events:none;
	display:inline-flex;
	align-items:center;
	justify-content:center;
	text-align:center;
	align-self:center;
	mix-blend-mode:difference;
}

.tdcl-hover-text h2{
	font-family:'Poppins',sans-serif;
	font-weight:800;
	font-size:clamp(40px, 8vw, 140px);
	line-height:1;
	color:#fff;
	opacity:0;
	transform:scale(.8);
	transition:transform 250ms linear, opacity 250ms ease;
	margin:0;
	white-space:normal;
	text-transform:uppercase;
	max-width:90vw;
	overflow-wrap:anywhere;
}

.tdcl-wrap.tdcl-is-scrolling .tdcl-hover-text h2{
	transition:transform 90ms linear, opacity 90ms ease;
}

.tdcl-hover-text.active h2{
	opacity:1;
	transform:scale(1);
}

.tdcl-scroll-text-target{
	opacity:0;
	transition:opacity 180ms ease;
}

.tdcl-scroll-text-target.tdcl-scroll-text-visible{
	opacity:1;
}

/* MOBILE */

@media(max-width:767px){

	.tdcl-col{
		flex:0 0 100%;
		max-width:100%;
	}

	.tdcl-hover-text h2{
		font-size:clamp(32px, 12vw, 80px);
	}
}

CSS;

	wp_add_inline_style( 'tdcl-style', $css );
}

add_action( 'wp_enqueue_scripts', 'tdcl_register_assets' );

/* =========================
   WIDGET
========================= */

function tdcl_register_widget( $widgets_manager = null ) {

	static $registered = false;

	if ( $registered ) {
		return;
	}

	if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
		return;
	}

	if ( null === $widgets_manager && class_exists( '\Elementor\Plugin' ) ) {
		$widgets_manager = \Elementor\Plugin::instance()->widgets_manager;
	}

	if ( ! $widgets_manager ) {
		return;
	}

	if ( ! class_exists( 'TDCL_Widget_3D_Card_Lab' ) ) {
		class TDCL_Widget_3D_Card_Lab extends \Elementor\Widget_Base {

			public function get_name() { return '3d-card-lab'; }
			public function get_title() { return __( 'Hover Gallery', 'hover-gallery-elementor' ); }
			public function get_icon() { return 'eicon-gallery-grid'; }
			public function get_categories() { return [ 'general', 'basic' ]; }
			public function get_keywords() { return [ 'hover', 'gallery', 'image', 'text' ]; }
			public function get_style_depends() { return [ 'tdcl-style' ]; }

			protected function register_controls() {

				$this->start_controls_section( 'section_items', [
					'label' => __( 'Cards', 'hover-gallery-elementor' ),
				] );

				$repeater = new \Elementor\Repeater();

				$repeater->add_control( 'item_image', [
					'label' => __( 'Image', 'hover-gallery-elementor' ),
					'type' => \Elementor\Controls_Manager::MEDIA,
					'default' => [
						'url' => \Elementor\Utils::get_placeholder_image_src(),
					],
				] );

				$repeater->add_control( 'item_title', [
					'label' => __( 'Hover Text', 'hover-gallery-elementor' ),
					'type' => \Elementor\Controls_Manager::TEXT,
					'default' => __( 'Card Title', 'hover-gallery-elementor' ),
				] );

				$this->add_control( 'items', [
					'label' => __( 'Cards', 'hover-gallery-elementor' ),
					'type' => \Elementor\Controls_Manager::REPEATER,
					'fields' => $repeater->get_controls(),
					'title_field' => '{{{ item_title }}}',
				] );

				$this->end_controls_section();

				$this->start_controls_section( 'section_scroll_animation', [
					'label' => __( 'Scroll Animation', 'hover-gallery-elementor' ),
				] );

				$this->add_control( 'scroll_hide_hover_text', [
					'label' => __( 'Hide Hover Text On Scroll', 'hover-gallery-elementor' ),
					'type' => \Elementor\Controls_Manager::SWITCHER,
					'label_on' => __( 'Yes', 'hover-gallery-elementor' ),
					'label_off' => __( 'No', 'hover-gallery-elementor' ),
					'return_value' => 'yes',
					'default' => 'yes',
				] );

				$this->add_control( 'scroll_handoff_selector', [
					'label' => __( 'Widget B Text Selector', 'hover-gallery-elementor' ),
					'type' => \Elementor\Controls_Manager::TEXT,
					'placeholder' => '#widget-b .elementor-heading-title',
					'description' => __( 'Optional. Add a CSS ID/class to the target text widget and enter its selector here.', 'hover-gallery-elementor' ),
					'condition' => [
						'scroll_hide_hover_text' => 'yes',
					],
				] );

				$this->add_control( 'scroll_handoff_direction', [
					'label' => __( 'Show In Widget B When Scrolling', 'hover-gallery-elementor' ),
					'type' => \Elementor\Controls_Manager::SELECT,
					'default' => 'up',
					'options' => [
						'up' => __( 'Up', 'hover-gallery-elementor' ),
						'down' => __( 'Down', 'hover-gallery-elementor' ),
						'any' => __( 'Any Direction', 'hover-gallery-elementor' ),
					],
					'condition' => [
						'scroll_hide_hover_text' => 'yes',
					],
				] );

				$this->end_controls_section();

				$this->start_controls_section( 'section_hover_text_style', [
					'label' => __( 'Hover Text', 'hover-gallery-elementor' ),
					'tab' => \Elementor\Controls_Manager::TAB_STYLE,
				] );

				$this->add_group_control( \Elementor\Group_Control_Typography::get_type(), [
					'name' => 'hover_text_typography',
					'label' => __( 'Typography', 'hover-gallery-elementor' ),
					'selector' => '{{WRAPPER}} .tdcl-hover-text h2',
					'exclude' => [ 'font_family', 'font_size' ],
				] );

				$this->add_control( 'hover_text_font_family', [
					'label' => __( 'Font Family', 'hover-gallery-elementor' ),
					'type' => \Elementor\Controls_Manager::FONT,
					'default' => 'Poppins',
					'selectors' => [
						'{{WRAPPER}} .tdcl-hover-text h2' => 'font-family: "{{VALUE}}", sans-serif;',
					],
				] );

				$this->add_responsive_control( 'hover_text_font_size', [
					'label' => __( 'Font Size', 'hover-gallery-elementor' ),
					'type' => \Elementor\Controls_Manager::SLIDER,
					'size_units' => [ 'px', 'em', 'rem', 'vw' ],
					'range' => [
						'px' => [
							'min' => 10,
							'max' => 220,
						],
						'em' => [
							'min' => 0.5,
							'max' => 12,
							'step' => 0.1,
						],
						'rem' => [
							'min' => 0.5,
							'max' => 12,
							'step' => 0.1,
						],
						'vw' => [
							'min' => 1,
							'max' => 20,
						],
					],
					'default' => [
						'unit' => 'vw',
						'size' => 8,
					],
					'tablet_default' => [
						'unit' => 'vw',
						'size' => 9,
					],
					'mobile_default' => [
						'unit' => 'vw',
						'size' => 12,
					],
					'selectors' => [
						'{{WRAPPER}} .tdcl-hover-text h2' => 'font-size: {{SIZE}}{{UNIT}};',
					],
				] );

				$this->end_controls_section();
			}

			protected function render() {

				$settings = $this->get_settings_for_display();

				if ( empty( $settings['items'] ) ) {
					return;
				}

				$widget_id                  = 'tdcl-wrap-' . $this->get_id();
				$scroll_hide_hover_text     = ! isset( $settings['scroll_hide_hover_text'] ) || 'yes' === $settings['scroll_hide_hover_text'];
				$scroll_handoff_selector    = ! empty( $settings['scroll_handoff_selector'] ) ? trim( $settings['scroll_handoff_selector'] ) : '';
				$scroll_handoff_direction   = ! empty( $settings['scroll_handoff_direction'] ) ? $settings['scroll_handoff_direction'] : 'up';

			?>

			<div id="<?php echo esc_attr( $widget_id ); ?>" class="tdcl-wrap">
				<div class="tdcl-row">

					<?php foreach ( $settings['items'] as $item ) : ?>

						<?php
						$item_title = ! empty( $item['item_title'] ) ? $item['item_title'] : '';
						$image_url  = ! empty( $item['item_image']['url'] ) ? $item['item_image']['url'] : \Elementor\Utils::get_placeholder_image_src();
						$image_alt  = '' !== $item_title ? $item_title : __( 'Gallery image', 'hover-gallery-elementor' );
						$item_id   = ! empty( $item['_id'] ) ? $item['_id'] : wp_unique_id( 'tdcl-item-' );
						?>

						<div class="tdcl-col" data-tdcl-hover-target="<?php echo esc_attr( $item_id ); ?>">

							<div class="tdcl-section">
								<div class="tdcl-inner">
									<img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $image_alt ); ?>">
								</div>
							</div>

						</div>

						<div class="tdcl-hover-text" data-tdcl-hover-text="<?php echo esc_attr( $item_id ); ?>">
							<h2><?php echo esc_html( $item_title ); ?></h2>
						</div>

					<?php endforeach; ?>

				</div>
			</div>

			<script>
			(function(){
				const wrap = document.getElementById(<?php echo wp_json_encode( $widget_id ); ?>);

				if (!wrap) {
					return;
				}

				const cols = wrap.querySelectorAll(".tdcl-col[data-tdcl-hover-target]");
				const texts = wrap.querySelectorAll(".tdcl-hover-text[data-tdcl-hover-text]");
				const hideOnScroll = <?php echo wp_json_encode( $scroll_hide_hover_text ); ?>;
				const handoffSelector = <?php echo wp_json_encode( $scroll_handoff_selector ); ?>;
				const handoffDirection = <?php echo wp_json_encode( $scroll_handoff_direction ); ?>;
				let activeTitle = "";
				let lastHoverTitle = "";
				let lastHoverAt = 0;
				let lastScrollY = window.pageYOffset || document.documentElement.scrollTop || 0;
				let scrollTimer = null;
				let handoffTarget = null;

				function clearActiveTexts() {
					texts.forEach((text) => text.classList.remove("active"));
				}

				function hideHandoffTarget() {
					if (handoffTarget) {
						handoffTarget.classList.remove("tdcl-scroll-text-visible");
					}
				}

				function findHoverText(target) {
					let matchedText = null;

					texts.forEach((text) => {
						if (text.getAttribute("data-tdcl-hover-text") === target) {
							matchedText = text;
						}
					});

					return matchedText;
				}

				function getHandoffTarget() {
					if (!handoffSelector) {
						return null;
					}

					if (handoffTarget && handoffTarget.isConnected) {
						return handoffTarget;
					}

					try {
						handoffTarget = document.querySelector(handoffSelector);
					} catch (error) {
						handoffTarget = null;
					}

					if (handoffTarget) {
						handoffTarget.classList.add("tdcl-scroll-text-target");
						handoffTarget.setAttribute("aria-live", "polite");
					}

					return handoffTarget;
				}

				function showHandoffTarget(title) {
					const target = getHandoffTarget();

					if (!target || !title) {
						return;
					}

					target.textContent = title;
					target.classList.add("tdcl-scroll-text-visible");
				}

				function handleScroll() {
					if (!hideOnScroll) {
						return;
					}

					const currentScrollY = window.pageYOffset || document.documentElement.scrollTop || 0;
					const direction = currentScrollY < lastScrollY ? "up" : currentScrollY > lastScrollY ? "down" : "none";
					const handoffTitle = activeTitle || (Date.now() - lastHoverAt < 1000 ? lastHoverTitle : "");
					const shouldShowHandoff = handoffTitle && handoffSelector && (handoffDirection === "any" || handoffDirection === direction);

					lastScrollY = currentScrollY;

					if (direction === "none") {
						return;
					}

					wrap.classList.add("tdcl-is-scrolling");
					clearActiveTexts();

					if (shouldShowHandoff) {
						showHandoffTarget(handoffTitle);
					}

					window.clearTimeout(scrollTimer);
					scrollTimer = window.setTimeout(() => {
						wrap.classList.remove("tdcl-is-scrolling");
					}, 140);
				}

				cols.forEach((col) => {
					col.addEventListener("mouseenter", () => {
						const target = col.getAttribute("data-tdcl-hover-target");
						const text = findHoverText(target);
						const title = text ? text.textContent.trim() : "";

						clearActiveTexts();
						hideHandoffTarget();
						activeTitle = title;
						lastHoverTitle = title;
						lastHoverAt = Date.now();

						if (text) {
							text.classList.add("active");
						}
					});

					col.addEventListener("mouseleave", () => {
						activeTitle = "";
						clearActiveTexts();
					});

					col.addEventListener("blur", () => {
						activeTitle = "";
						clearActiveTexts();
					});
				});

				getHandoffTarget();
				window.addEventListener("scroll", handleScroll, { passive: true });
			})();
			</script>

			<?php
			}
		}
	}

	if ( method_exists( $widgets_manager, 'register' ) ) {
		$widgets_manager->register( new TDCL_Widget_3D_Card_Lab() );
	} elseif ( method_exists( $widgets_manager, 'register_widget_type' ) ) {
		$widgets_manager->register_widget_type( new TDCL_Widget_3D_Card_Lab() );
	} else {
		return;
	}

	$registered = true;
}

add_action( 'elementor/widgets/register', 'tdcl_register_widget' );
add_action( 'elementor/widgets/widgets_registered', 'tdcl_register_widget' );
