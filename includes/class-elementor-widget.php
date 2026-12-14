<?php
namespace TWTC;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Css_Filter;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

/**
 * Elementor widget: Triad Wealth Team.
 */
class Elementor_Widget extends Widget_Base {

	public function get_name() {
		return 'twtc-team-cards';
	}

	public function get_title() {
		return __( 'Triad Wealth Team', 'triad-wealth-team-cards' );
	}

	public function get_icon() {
		return 'eicon-person';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_keywords() {
		return array( 'team', 'triad', 'wealth', 'bio', 'staff', 'people' );
	}

	public function get_style_depends(): array {
		return array( 'twtc' );
	}

	public function get_script_depends(): array {
		return array( 'twtc' );
	}

	/** Synced data changes without the page being saved; never cache output. */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/*
	 * No has_widget_inner_wrapper() override: Elementor drops the
	 * .elementor-widget-container only when the Optimized Markup experiment is
	 * on, and its Advanced-tab margin/padding CSS targets that container
	 * whenever the experiment is off. Forcing false lost those settings there.
	 */

	private function tri( string $id, string $label, string $help = '' ): void {
		$this->add_control(
			$id,
			array(
				'label'       => $label,
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => array(
					''    => __( 'Site default', 'triad-wealth-team-cards' ),
					'yes' => __( 'Show', 'triad-wealth-team-cards' ),
					'no'  => __( 'Hide', 'triad-wealth-team-cards' ),
				),
				'description' => $help,
			)
		);
	}

	protected function register_controls() {
		$this->content_controls();
		$this->style_layout();
		$this->style_card();
		$this->style_photo();
		$this->style_text();
		$this->style_groups();
		$this->style_modal();
		$this->style_disclosure();
	}

	private function content_controls(): void {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Team', 'triad-wealth-team-cards' ) ) );

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'triad-wealth-team-cards' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'grid',
				'options' => array(
					'grid'    => __( 'Grid – photo above text', 'triad-wealth-team-cards' ),
					'overlay' => __( 'Overlay – text over photo', 'triad-wealth-team-cards' ),
					'list'    => __( 'List – photo beside text', 'triad-wealth-team-cards' ),
				),
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'triad-wealth-team-cards' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '4',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options'        => array_combine( array( '1', '2', '3', '4', '5', '6' ), array( '1', '2', '3', '4', '5', '6' ) ),
				'selectors'      => array( '{{WRAPPER}} .twtc__grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ),
			)
		);

		$group_options = array();
		foreach ( Repository::groups() as $g ) {
			$group_options[ $g['id'] ] = $g['name'];
		}
		$this->add_control(
			'groups',
			array(
				'label'       => __( 'Only these groups', 'triad-wealth-team-cards' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => $group_options,
				'label_block' => true,
				'description' => __( 'Leave empty for everyone this site shows. Who appears and in what order is set in Settings → Triad Wealth Team.', 'triad-wealth-team-cards' ),
			)
		);

		$this->tri( 'show_groups', __( 'Group headings', 'triad-wealth-team-cards' ) );
		$this->tri( 'show_photo', __( 'Photo', 'triad-wealth-team-cards' ) );
		$this->tri( 'show_title', __( 'Job title', 'triad-wealth-team-cards' ) );
		$this->tri( 'show_bio', __( 'Bio popup', 'triad-wealth-team-cards' ) );

		$this->add_control(
			'cue',
			array(
				'label'   => __( 'Bio link style', 'triad-wealth-team-cards' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'text_arrow',
				'options' => array(
					'text_arrow' => __( 'Text + arrow', 'triad-wealth-team-cards' ),
					'text'       => __( 'Text', 'triad-wealth-team-cards' ),
					'arrow'      => __( 'Arrow', 'triad-wealth-team-cards' ),
					'none'       => __( 'None (whole card opens the bio)', 'triad-wealth-team-cards' ),
				),
			)
		);
		$this->add_control(
			'cue_text',
			array(
				'label'     => __( 'Bio link text', 'triad-wealth-team-cards' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'View bio', 'triad-wealth-team-cards' ),
				'condition' => array( 'cue' => array( 'text_arrow', 'text' ) ),
			)
		);

		$tags = array_combine( Renderer::TAGS, Renderer::TAGS );
		$this->add_control(
			'name_tag',
			array(
				'label'   => __( 'Name HTML tag', 'triad-wealth-team-cards' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => $tags,
			)
		);
		$this->add_control(
			'group_tag',
			array(
				'label'   => __( 'Group heading HTML tag', 'triad-wealth-team-cards' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => $tags,
			)
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_disclosure', array( 'label' => __( 'Disclosures', 'triad-wealth-team-cards' ) ) );
		$this->tri( 'show_intro', __( 'Partnership disclosure (above)', 'triad-wealth-team-cards' ), __( 'Text is managed centrally by Triad Wealth.', 'triad-wealth-team-cards' ) );
		$this->tri( 'show_disclaimer', __( 'Disclaimer (below)', 'triad-wealth-team-cards' ) );
		$this->end_controls_section();
	}

	private function style_layout(): void {
		$this->start_controls_section( 'style_layout', array( 'label' => __( 'Layout', 'triad-wealth-team-cards' ), 'tab' => Controls_Manager::TAB_STYLE ) );

		$this->add_responsive_control(
			'column_gap',
			array(
				'label'      => __( 'Column gap', 'triad-wealth-team-cards' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'max' => 120 ) ),
				'selectors'  => array( '{{WRAPPER}} .twtc__grid' => 'column-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'row_gap',
			array(
				'label'      => __( 'Row gap', 'triad-wealth-team-cards' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'max' => 120 ) ),
				'selectors'  => array( '{{WRAPPER}} .twtc__grid' => 'row-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'text_align',
			array(
				'label'     => __( 'Text alignment', 'triad-wealth-team-cards' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'triad-wealth-team-cards' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'triad-wealth-team-cards' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'triad-wealth-team-cards' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors_dictionary' => array(
					'left'   => 'text-align:left;--twtc-cue-self:flex-start;',
					'center' => 'text-align:center;--twtc-cue-self:center;',
					'right'  => 'text-align:right;--twtc-cue-self:flex-end;',
				),
				'selectors' => array( '{{WRAPPER}} .twtc__body' => '{{VALUE}}' ),
			)
		);

		$this->end_controls_section();
	}

	private function style_card(): void {
		$this->start_controls_section( 'style_card', array( 'label' => __( 'Card', 'triad-wealth-team-cards' ), 'tab' => Controls_Manager::TAB_STYLE ) );

		$this->add_responsive_control(
			'card_padding',
			array(
				'label'      => __( 'Padding', 'triad-wealth-team-cards' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem', '%' ),
				'selectors'  => array( '{{WRAPPER}} .twtc__card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'body_padding',
			array(
				'label'      => __( 'Text area padding', 'triad-wealth-team-cards' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem', '%' ),
				'selectors'  => array( '{{WRAPPER}} .twtc__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control( Group_Control_Border::get_type(), array( 'name' => 'card_border', 'selector' => '{{WRAPPER}} .twtc__card' ) );
		$this->add_responsive_control(
			'card_radius',
			array(
				'label'      => __( 'Border radius', 'triad-wealth-team-cards' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem' ),
				'selectors'  => array( '{{WRAPPER}} .twtc__card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->start_controls_tabs( 'card_tabs' );

		$this->start_controls_tab( 'card_normal', array( 'label' => __( 'Normal', 'triad-wealth-team-cards' ) ) );
		$this->add_group_control( Group_Control_Background::get_type(), array( 'name' => 'card_bg', 'types' => array( 'classic', 'gradient' ), 'selector' => '{{WRAPPER}} .twtc__card' ) );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array( 'name' => 'card_shadow', 'selector' => '{{WRAPPER}} .twtc__card' ) );
		$this->end_controls_tab();

		$this->start_controls_tab( 'card_hover', array( 'label' => __( 'Hover', 'triad-wealth-team-cards' ) ) );
		$this->add_group_control( Group_Control_Background::get_type(), array( 'name' => 'card_bg_hover', 'types' => array( 'classic', 'gradient' ), 'selector' => '{{WRAPPER}} .twtc__card--has-bio:hover' ) );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array( 'name' => 'card_shadow_hover', 'selector' => '{{WRAPPER}} .twtc__card--has-bio:hover' ) );
		$this->add_control(
			'card_border_hover',
			array(
				'label'     => __( 'Border color', 'triad-wealth-team-cards' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .twtc__card--has-bio:hover' => 'border-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'card_lift',
			array(
				'label'     => __( 'Lift (px)', 'triad-wealth-team-cards' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'max' => 20 ) ),
				'selectors' => array( '{{WRAPPER}} .twtc' => '--twtc-lift: {{SIZE}}px;' ),
			)
		);
		$this->add_control(
			'card_transition',
			array(
				'label'     => __( 'Transition (ms)', 'triad-wealth-team-cards' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'max' => 1000, 'step' => 50 ) ),
				'selectors' => array( '{{WRAPPER}} .twtc' => '--twtc-speed: {{SIZE}}ms;' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	private function style_photo(): void {
		$this->start_controls_section(
			'style_photo',
			array(
				'label' => __( 'Photo', 'triad-wealth-team-cards' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'photo_ratio',
			array(
				'label'     => __( 'Aspect ratio', 'triad-wealth-team-cards' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array(
					''       => __( 'Default (4:5)', 'triad-wealth-team-cards' ),
					'1 / 1'  => '1:1',
					'4 / 5'  => '4:5',
					'3 / 4'  => '3:4',
					'2 / 3'  => '2:3',
					'16 / 9' => '16:9',
				),
				'selectors' => array( '{{WRAPPER}} .twtc' => '--twtc-ratio: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'photo_width',
			array(
				'label'      => __( 'Photo width', 'triad-wealth-team-cards' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'min' => 48, 'max' => 400 ) ),
				'selectors'  => array( '{{WRAPPER}} .twtc' => '--twtc-list-photo: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'layout' => 'list' ),
			)
		);
		$this->add_control(
			'photo_position',
			array(
				'label'     => __( 'Focal point', 'triad-wealth-team-cards' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array(
					''              => __( 'Default (top)', 'triad-wealth-team-cards' ),
					'center top'    => __( 'Top', 'triad-wealth-team-cards' ),
					'center 20%'    => __( 'Upper', 'triad-wealth-team-cards' ),
					'center center' => __( 'Center', 'triad-wealth-team-cards' ),
				),
				'selectors' => array( '{{WRAPPER}} .twtc__img' => 'object-position: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'photo_radius',
			array(
				'label'      => __( 'Border radius', 'triad-wealth-team-cards' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .twtc__media' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'photo_spacing',
			array(
				'label'      => __( 'Space between photo and text', 'triad-wealth-team-cards' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .twtc' => '--twtc-photo-gap: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'layout!' => 'overlay' ),
			)
		);
		$this->add_control(
			'placeholder_bg',
			array(
				'label'     => __( 'No-photo background', 'triad-wealth-team-cards' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .twtc__media--placeholder' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'placeholder_color',
			array(
				'label'     => __( 'No-photo initials color', 'triad-wealth-team-cards' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .twtc__media--placeholder' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'overlay_color',
			array(
				'label'     => __( 'Overlay gradient color', 'triad-wealth-team-cards' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .twtc' => '--twtc-overlay: {{VALUE}};' ),
				'condition' => array( 'layout' => 'overlay' ),
			)
		);

		$this->start_controls_tabs( 'photo_tabs' );
		$this->start_controls_tab( 'photo_normal', array( 'label' => __( 'Normal', 'triad-wealth-team-cards' ) ) );
		$this->add_group_control( Group_Control_Css_Filter::get_type(), array( 'name' => 'photo_filter', 'selector' => '{{WRAPPER}} .twtc__img' ) );
		$this->end_controls_tab();
		$this->start_controls_tab( 'photo_hover', array( 'label' => __( 'Hover', 'triad-wealth-team-cards' ) ) );
		$this->add_group_control( Group_Control_Css_Filter::get_type(), array( 'name' => 'photo_filter_hover', 'selector' => '{{WRAPPER}} .twtc__card--has-bio:hover .twtc__img' ) );
		$this->add_control(
			'photo_zoom',
			array(
				'label'     => __( 'Zoom', 'triad-wealth-team-cards' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 1, 'max' => 1.2, 'step' => 0.01 ) ),
				'selectors' => array( '{{WRAPPER}} .twtc' => '--twtc-zoom: {{SIZE}};' ),
			)
		);
		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/** Name, job title, bio link. */
	private function style_text(): void {
		$parts = array(
			'name'  => array( __( 'Name', 'triad-wealth-team-cards' ), '.twtc__name' ),
			'title' => array( __( 'Job title', 'triad-wealth-team-cards' ), '.twtc__title' ),
			'cue'   => array( __( 'Bio link', 'triad-wealth-team-cards' ), '.twtc__cue' ),
		);

		foreach ( $parts as $key => list( $label, $selector ) ) {
			$this->start_controls_section( 'style_' . $key, array( 'label' => $label, 'tab' => Controls_Manager::TAB_STYLE ) );

			$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => $key . '_typo', 'selector' => '{{WRAPPER}} ' . $selector ) );
			$this->add_control(
				$key . '_color',
				array(
					'label'     => __( 'Color', 'triad-wealth-team-cards' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} ' . $selector => 'color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				$key . '_color_hover',
				array(
					'label'     => __( 'Color on card hover', 'triad-wealth-team-cards' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .twtc__card--has-bio:hover ' . $selector => 'color: {{VALUE}};' ),
				)
			);
			$this->add_responsive_control(
				$key . '_spacing',
				array(
					'label'      => __( 'Space above', 'triad-wealth-team-cards' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( 'px', 'em', 'rem' ),
					'range'      => array( 'px' => array( 'max' => 60 ) ),
					'selectors'  => array( '{{WRAPPER}} ' . $selector => 'margin-top: {{SIZE}}{{UNIT}};' ),
				)
			);
			if ( 'cue' === $key ) {
				$this->add_control(
					'cue_icon_size',
					array(
						'label'     => __( 'Arrow size', 'triad-wealth-team-cards' ),
						'type'      => Controls_Manager::SLIDER,
						'range'     => array( 'px' => array( 'min' => 10, 'max' => 64 ) ),
						'selectors' => array( '{{WRAPPER}} .twtc__cue-icon' => 'width: {{SIZE}}px; height: {{SIZE}}px;' ),
					)
				);
			}

			$this->end_controls_section();
		}
	}

	private function style_groups(): void {
		$this->start_controls_section( 'style_groups', array( 'label' => __( 'Group headings', 'triad-wealth-team-cards' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'group_typo', 'selector' => '{{WRAPPER}} .twtc__group-title' ) );
		$this->add_control(
			'group_color',
			array(
				'label'     => __( 'Color', 'triad-wealth-team-cards' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .twtc__group-title' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'group_title_spacing',
			array(
				'label'      => __( 'Space below heading', 'triad-wealth-team-cards' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'max' => 100 ) ),
				'selectors'  => array( '{{WRAPPER}} .twtc__group-title' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'group_spacing',
			array(
				'label'      => __( 'Space between groups', 'triad-wealth-team-cards' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'max' => 200 ) ),
				'selectors'  => array( '{{WRAPPER}} .twtc' => '--twtc-group-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	private function style_modal(): void {
		$this->start_controls_section( 'style_modal', array( 'label' => __( 'Bio popup', 'triad-wealth-team-cards' ), 'tab' => Controls_Manager::TAB_STYLE ) );

		$this->add_control(
			'modal_backdrop',
			array(
				'label'     => __( 'Page overlay color', 'triad-wealth-team-cards' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .twtc__modal::backdrop' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'modal_bg',
			array(
				'label'     => __( 'Background', 'triad-wealth-team-cards' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .twtc__modal' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'modal_width',
			array(
				'label'      => __( 'Max width', 'triad-wealth-team-cards' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vw' ),
				'range'      => array( 'px' => array( 'min' => 320, 'max' => 1400 ) ),
				'selectors'  => array( '{{WRAPPER}} .twtc__modal' => '--twtc-modal-width: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'modal_padding',
			array(
				'label'      => __( 'Padding', 'triad-wealth-team-cards' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'selectors'  => array( '{{WRAPPER}} .twtc__modal-content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'modal_radius',
			array(
				'label'      => __( 'Border radius', 'triad-wealth-team-cards' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 48 ) ),
				'selectors'  => array( '{{WRAPPER}} .twtc__modal' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'modal_photo_width',
			array(
				'label'      => __( 'Photo column width', 'triad-wealth-team-cards' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'min' => 120, 'max' => 600 ) ),
				'selectors'  => array( '{{WRAPPER}} .twtc__modal' => '--twtc-modal-photo: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'modal_photo_radius',
			array(
				'label'      => __( 'Photo border radius', 'triad-wealth-team-cards' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .twtc__modal-media' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		foreach ( array(
			'modal_name'  => array( __( 'Name', 'triad-wealth-team-cards' ), '.twtc__modal-name' ),
			'modal_title' => array( __( 'Job title', 'triad-wealth-team-cards' ), '.twtc__modal-title' ),
			'modal_bio'   => array( __( 'Bio', 'triad-wealth-team-cards' ), '.twtc__modal-bio' ),
		) as $key => list( $label, $selector ) ) {
			$this->add_control( $key . '_heading', array( 'label' => $label, 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
			$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => $key . '_typo', 'selector' => '{{WRAPPER}} ' . $selector ) );
			$this->add_control(
				$key . '_color',
				array(
					'label'     => __( 'Color', 'triad-wealth-team-cards' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} ' . $selector => 'color: {{VALUE}};' ),
				)
			);
		}

		$this->add_control( 'close_heading', array( 'label' => __( 'Close button', 'triad-wealth-team-cards' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control(
			'close_color',
			array(
				'label'     => __( 'Color', 'triad-wealth-team-cards' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .twtc__close' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'close_bg',
			array(
				'label'     => __( 'Background', 'triad-wealth-team-cards' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .twtc__close' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	private function style_disclosure(): void {
		$this->start_controls_section( 'style_disclosure', array( 'label' => __( 'Disclosures', 'triad-wealth-team-cards' ), 'tab' => Controls_Manager::TAB_STYLE ) );

		foreach ( array(
			'intro'      => array( __( 'Partnership disclosure', 'triad-wealth-team-cards' ), '.twtc__intro' ),
			'disclaimer' => array( __( 'Disclaimer', 'triad-wealth-team-cards' ), '.twtc__disclaimer' ),
		) as $key => list( $label, $selector ) ) {
			$this->add_control( $key . '_heading', array( 'label' => $label, 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
			$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => $key . '_typo', 'selector' => '{{WRAPPER}} ' . $selector ) );
			$this->add_control(
				$key . '_color',
				array(
					'label'     => __( 'Color', 'triad-wealth-team-cards' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} ' . $selector => 'color: {{VALUE}};' ),
				)
			);
			$this->add_responsive_control(
				$key . '_width',
				array(
					'label'      => __( 'Max width', 'triad-wealth-team-cards' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( 'px', '%', 'ch' ),
					'range'      => array( 'px' => array( 'min' => 200, 'max' => 1600 ) ),
					'selectors'  => array( '{{WRAPPER}} ' . $selector => 'max-width: {{SIZE}}{{UNIT}};' ),
				)
			);
			$this->add_responsive_control(
				$key . '_spacing',
				array(
					'label'      => __( 'Space between it and the cards', 'triad-wealth-team-cards' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( 'px', 'em', 'rem' ),
					'range'      => array( 'px' => array( 'max' => 160 ) ),
					'selectors'  => array( '{{WRAPPER}} ' . $selector => ( 'intro' === $key ? 'margin-bottom' : 'margin-top' ) . ': {{SIZE}}{{UNIT}};' ),
				)
			);
		}
		$this->add_responsive_control(
			'disclosure_align',
			array(
				'label'     => __( 'Alignment', 'triad-wealth-team-cards' ),
				'type'      => Controls_Manager::CHOOSE,
				'separator' => 'before',
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'triad-wealth-team-cards' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'triad-wealth-team-cards' ), 'icon' => 'eicon-text-align-center' ),
				),
				'selectors_dictionary' => array( 'left' => 'text-align:left;margin-inline:0;', 'center' => 'text-align:center;margin-inline:auto;' ),
				'selectors' => array( '{{WRAPPER}} .twtc__intro, {{WRAPPER}} .twtc__disclaimer' => '{{VALUE}}' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$tri = static fn( $v ) => 'yes' === $v ? true : ( 'no' === $v ? false : null );

		$is_editor = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();

		echo Renderer::render( // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
			array(
				'layout'          => $s['layout'] ?? 'grid',
				'groups'          => (array) ( $s['groups'] ?? array() ),
				'show_groups'     => $tri( $s['show_groups'] ?? '' ),
				'show_photo'      => $tri( $s['show_photo'] ?? '' ),
				'show_title'      => $tri( $s['show_title'] ?? '' ),
				'show_bio'        => $tri( $s['show_bio'] ?? '' ),
				'show_intro'      => $tri( $s['show_intro'] ?? '' ),
				'show_disclaimer' => $tri( $s['show_disclaimer'] ?? '' ),
				'cue'             => $s['cue'] ?? 'text_arrow',
				'cue_text'        => $s['cue_text'] ?? '',
				'name_tag'        => $s['name_tag'] ?? 'h3',
				'group_tag'       => $s['group_tag'] ?? 'h2',
				'empty_notice'    => $is_editor,
			)
		);
	}
}
