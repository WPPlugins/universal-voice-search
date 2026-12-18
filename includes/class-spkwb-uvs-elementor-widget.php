<?php
/**
 * Elementor "Voice Mic" widget. Loaded only from the elementor/widgets/register action.
 *
 * The widget name stays 'Floating Mic' so pages built with 3.x keep their widget.
 *
 * @package Universal_Voice_Search
 */

defined( 'ABSPATH' ) || exit;

/**
 * Voice Mic widget: a button that opens the voice search box and starts listening.
 */
class SPKWB_UVS_Elementor_Widget extends \Elementor\Widget_Base {

	/**
	 * Widget name (kept from 3.x for compatibility with saved pages).
	 *
	 * @return string
	 */
	public function get_name() {
		return 'Floating Mic';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Voice Mic', 'universal-voice-search' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-microphone';
	}

	/**
	 * Widget categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'speak2web' );
	}

	/**
	 * Search keywords.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'mic', 'voice', 'speech', 'search' );
	}

	/**
	 * Controls. IDs match 3.x so saved colours and sizes carry over.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'content_section',
			array(
				'label' => esc_html__( 'Voice Mic', 'universal-voice-search' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'icon',
			array(
				'label'   => esc_html__( 'Icon', 'universal-voice-search' ),
				'type'    => \Elementor\Controls_Manager::ICONS,
				'default' => array(
					'value'   => 'fas fa-microphone',
					'library' => 'fa-solid',
				),
			)
		);

		$this->add_control(
			'icon_color',
			array(
				'label'     => esc_html__( 'Icon color', 'universal-voice-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .spkwb-uvs-el-mic' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'icon_animation_color',
			array(
				'label'     => esc_html__( 'Icon color while listening', 'universal-voice-search' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .spkwb-uvs-el-mic.is-listening' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'width',
			array(
				'label'      => esc_html__( 'Icon size', 'universal-voice-search' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min'  => 16,
						'max'  => 100,
						'step' => 2,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 30,
				),
				'selectors'  => array(
					'{{WRAPPER}} .spkwb-uvs-el-mic' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render the button. Hidden by CSS until the script confirms the browser supports speech recognition.
	 *
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		?>
		<button type="button" class="spkwb-uvs-trigger spkwb-uvs-el-mic" aria-label="<?php esc_attr_e( 'Search by voice', 'universal-voice-search' ); ?>">
			<?php \Elementor\Icons_Manager::render_icon( $settings['icon'], array( 'aria-hidden' => 'true' ) ); ?>
		</button>
		<?php
	}
}
