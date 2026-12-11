<?php
/**
 * Plugin Name: Elementor Whole Widget Link for Icon Box
 * Description: Adds full clickable links to Elementor widgets and containers under Advanced.
 * Version: 1.2.0
 * Author: srkpics
 * Author URI: https://sumonrahmankabbo.com/
 * Text Domain: elementor-whole-widget-link
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function srk_wwl_register_controls( $element ) {
    $container = 'container' === $element->get_name();
    $element->start_controls_section( 'srk_global_widget_link_section', [
        'label' => $container ? 'Whole Container Link' : 'Whole Widget Link',
        'tab' => \Elementor\Controls_Manager::TAB_ADVANCED,
    ] );
    $element->add_control( 'srk_global_widget_link', [
        'label' => 'Link',
        'type' => \Elementor\Controls_Manager::URL,
        'placeholder' => 'https://your-link.com',
        'show_external' => true,
        'dynamic' => [ 'active' => true ],
        'description' => 'Makes the whole element clickable. Existing inner links and controls remain independent.',
    ] );
    $element->end_controls_section();
}
add_action( 'elementor/element/common/_section_style/after_section_end', 'srk_wwl_register_controls', 10, 1 );
add_action( 'elementor/element/container/section_layout/after_section_end', 'srk_wwl_register_controls', 10, 1 );

function srk_wwl_render( $element ) {
    $settings = $element->get_settings_for_display();
    $link = $settings['srk_global_widget_link'] ?? [];
    if ( empty( $link['url'] ) || ! is_string( $link['url'] ) ) return;
    $url = esc_url_raw( $link['url'], [ 'http', 'https', 'mailto', 'tel' ] );
    if ( ! $url ) return;
    // Avoid competing with Elementor's native linked container.
    if ( 'container' === $element->get_name() && 'a' === ( $settings['html_tag'] ?? '' ) ) return;
    $element->add_render_attribute( '_wrapper', [
        'class' => 'srk-widget-link-wrap',
        'data-srk-link' => $url,
        'role' => 'link',
        'tabindex' => '0',
    ] );
    if ( ! empty( $link['is_external'] ) ) $element->add_render_attribute( '_wrapper', 'data-srk-target', '_blank' );
    if ( ! empty( $link['nofollow'] ) ) $element->add_render_attribute( '_wrapper', 'data-srk-rel', 'nofollow' );
}
add_action( 'elementor/frontend/widget/before_render', 'srk_wwl_render', 10, 1 );
add_action( 'elementor/frontend/container/before_render', 'srk_wwl_render', 10, 1 );

add_action( 'wp_head', function() {
    ?>
<style id="srk-wwl-css">
.srk-widget-link-wrap, .srk-widget-link-wrap * { cursor: pointer; }
.srk-widget-link-wrap :is(input, textarea, [contenteditable="true"]) { cursor: text; }
.srk-widget-link-wrap :is(input[type="checkbox"], input[type="radio"], input[type="submit"], select, button, a) { cursor: pointer; }
.srk-widget-link-wrap:focus-visible { outline: 2px solid currentColor; outline-offset: 3px; }
</style>
    <?php
} );
add_action( 'wp_footer', function() {
    ?>
<script id="srk-wwl-js">
(function () {
    'use strict';
    const selector = '.srk-widget-link-wrap[data-srk-link]';
    const interactive = 'a, button, input, select, textarea, label, summary, iframe, video, audio, [contenteditable]:not([contenteditable="false"]), [role="button"], [role="checkbox"], [role="tab"], [role="switch"], [role="combobox"]';
    function inEditor() {
        return !!(window.elementorFrontend && typeof window.elementorFrontend.isEditMode === 'function' && window.elementorFrontend.isEditMode());
    }
    function navigate(wrapper, event) {
        let url;
        try { url = new URL(wrapper.dataset.srkLink, document.baseURI); } catch (_) { return; }
        if (!['http:', 'https:', 'mailto:', 'tel:'].includes(url.protocol)) return;
        const link = document.createElement('a');
        link.href = url.href;
        const external = wrapper.dataset.srkTarget === '_blank' || event.ctrlKey || event.metaKey || event.shiftKey || event.button === 1;
        if (external) link.target = '_blank';
        link.rel = (wrapper.dataset.srkRel === 'nofollow' ? 'nofollow ' : '') + (external ? 'noopener noreferrer' : '');
        document.body.appendChild(link);
        link.click();
        link.remove();
    }
    function onClick(event) {
        if (inEditor() || event.defaultPrevented || !(event.target instanceof Element) || event.altKey) return;
        if (event.type === 'auxclick' ? event.button !== 1 : event.button !== 0) return;
        const wrapper = event.target.closest(selector);
        if (!wrapper || event.target.closest(interactive)) return;
        const selection = window.getSelection();
        if (selection && !selection.isCollapsed && wrapper.contains(selection.anchorNode)) return;
        event.preventDefault();
        navigate(wrapper, event);
    }
    document.addEventListener('click', onClick);
    document.addEventListener('auxclick', onClick);
    document.addEventListener('keydown', function(event) {
        if (inEditor() || event.defaultPrevented || event.key !== 'Enter' || !(event.target instanceof Element) || !event.target.matches(selector)) return;
        event.preventDefault();
        navigate(event.target, event);
    });
})();
</script>
    <?php
} );
