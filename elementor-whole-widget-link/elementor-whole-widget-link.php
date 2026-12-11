<?php
/**
 * Plugin Name: Elementor Whole Widget Link for Icon Box
 * Description: Adds full clickable links to Elementor widgets and containers under Advanced.
 * Version: 1.3.0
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
    ] );
    if ( ! empty( $link['is_external'] ) ) $element->add_render_attribute( '_wrapper', 'data-srk-target', '_blank' );
    if ( ! empty( $link['nofollow'] ) ) $element->add_render_attribute( '_wrapper', 'data-srk-rel', 'nofollow' );
}
add_action( 'elementor/frontend/widget/before_render', 'srk_wwl_render', 10, 1 );
add_action( 'elementor/frontend/container/before_render', 'srk_wwl_render', 10, 1 );

add_action( 'wp_head', function() {
    ?>
<style id="srk-wwl-css">
.srk-widget-link-wrap { isolation: isolate; }
.srk-widget-link-wrap.srk-link-static { position: relative; }
.srk-widget-link-wrap, .srk-widget-link-wrap * { cursor: pointer; }
.srk-widget-link-wrap > .srk-native-link { position: absolute !important; inset: 0 !important; display: block !important; z-index: 1; background: transparent !important; border: 0 !important; padding: 0 !important; margin: 0 !important; width: auto !important; height: auto !important; text-decoration: none !important; }
.srk-widget-link-wrap .srk-link-interactive { z-index: 2; }
.srk-widget-link-wrap .srk-link-interactive.srk-link-static { position: relative; }
.srk-widget-link-wrap :is(input, textarea, [contenteditable="true"]) { cursor: text; }
.srk-widget-link-wrap :is(input[type="checkbox"], input[type="radio"], input[type="submit"], select, button, a) { cursor: pointer; }
.srk-native-link:focus-visible { outline: 2px solid currentColor; outline-offset: -3px; }
</style>
    <?php
} );
add_action( 'wp_footer', function() {
    ?>
<script id="srk-wwl-js">
(function () {
    'use strict';
    const selector = '.srk-widget-link-wrap[data-srk-link]';
    const interactive = 'a, button, input, select, textarea, label, summary, iframe, video, audio, [contenteditable]:not([contenteditable="false"]), [role="button"], [role="checkbox"], [role="tab"], [role="switch"], [role="combobox"], [tabindex]:not([tabindex="-1"])';
    function inEditor() {
        return document.body.classList.contains('elementor-editor-active') || !!(window.elementorFrontend && typeof window.elementorFrontend.isEditMode === 'function' && window.elementorFrontend.isEditMode());
    }
    function position(el) {
        if (getComputedStyle(el).position === 'static') el.classList.add('srk-link-static');
    }
    function setup(wrapper) {
        if (inEditor() || wrapper.closest('a')) return;
        let url;
        try { url = new URL(wrapper.dataset.srkLink, document.baseURI); } catch (_) { return; }
        if (!['http:', 'https:', 'mailto:', 'tel:'].includes(url.protocol)) return;
        position(wrapper);
        let link = Array.from(wrapper.children).find(el => el.classList.contains('srk-native-link'));
        if (!link) {
            link = document.createElement('a');
            link.className = 'srk-native-link';
            wrapper.appendChild(link);
        }
        link.href = url.href;
        if (wrapper.dataset.srkTarget === '_blank') link.target = '_blank'; else link.removeAttribute('target');
        link.rel = (wrapper.dataset.srkRel === 'nofollow' ? 'nofollow ' : '') + (link.target === '_blank' ? 'noopener noreferrer' : '');
        const heading = wrapper.querySelector('h1,h2,h3,h4,h5,h6');
        link.setAttribute('aria-label', (heading && heading.textContent.trim()) || wrapper.getAttribute('aria-label') || wrapper.textContent.trim().replace(/\s+/g, ' ').slice(0, 150) || 'Open ' + url.href);
        wrapper.querySelectorAll(interactive + ', ' + selector).forEach(function(el) {
            if (el === link || el.classList.contains('srk-native-link')) return;
            position(el);
            el.classList.add('srk-link-interactive');
        });
    }
    function scan(root) {
        if (inEditor()) return;
        if (root instanceof Element && root.matches(selector)) setup(root);
        root.querySelectorAll(selector).forEach(setup);
    }
    function init() {
        scan(document);
        if (inEditor()) return;
        const observer = new MutationObserver(function(records) {
            records.forEach(function(record) {
                record.addedNodes.forEach(function(node) {
                    if (!(node instanceof Element) || node.classList.contains('srk-native-link')) return;
                    const parent = node.parentElement && node.parentElement.closest(selector);
                    if (parent) setup(parent);
                    scan(node);
                });
            });
        });
        observer.observe(document.body, {childList: true, subtree: true});
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once:true}); else init();
})();
</script>
    <?php
} );
