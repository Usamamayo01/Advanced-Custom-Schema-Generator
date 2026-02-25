<?php
/**
 * Schema Output – hooks into wp_head and outputs JSON-LD for the current post/page.
 *
 * @package UAS_Schema_Generator
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class UAS_Schema_Output
 */
class UAS_Schema_Output {

    /**
     * Schema builder instance.
     *
     * @var UAS_Schema_Builder
     */
    private $builder;

    /**
     * Constructor – register wp_head hook.
     */
    public function __construct() {
        $this->builder = new UAS_Schema_Builder();
        add_action( 'wp_head', array( $this, 'output_schema' ), 5 );
    }

    /**
     * Output the JSON-LD block in <head>.
     */
    public function output_schema() {
        // Respect global disable setting.
        if ( uas_schema_is_disabled() ) {
            return;
        }

        // Only run on singular pages.
        if ( ! is_singular() ) {
            return;
        }

        $post_id = get_the_ID();
        if ( ! $post_id ) {
            return;
        }

        // Check per-post enable toggle.
        $enabled = get_post_meta( $post_id, '_uas_schema_enabled', true );
        if ( empty( $enabled ) ) {
            return;
        }

        // Build schema nodes.
        $nodes = $this->build_nodes( $post_id );

        if ( empty( $nodes ) ) {
            return;
        }

        // Hook for Pro / add-ons.
        $nodes = apply_filters( 'uas_schema_nodes', $nodes, $post_id );

        $document = $this->builder->combine( $nodes );
        $json     = uas_schema_encode( $document );

        if ( empty( $json ) ) {
            return;
        }

        // Output the script tag.
        echo '<script type="application/ld+json">' . "\n";
        echo $json . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-LD is safe to output directly.
        echo '</script>' . "\n";

        // Debug mode: output schema as HTML comment too.
        $settings = uas_schema_get_settings();
        if ( ! empty( $settings['debug_mode'] ) ) {
            echo '<!-- UAS Schema Generator Debug -->' . "\n";
            echo '<!-- ' . esc_html( $json ) . ' -->' . "\n";
        }
    }

    /**
     * Build the array of schema nodes for a given post.
     *
     * @param int $post_id Post ID.
     * @return array
     */
    private function build_nodes( $post_id ) {
        $post           = get_post( $post_id );
        $selected_types = get_post_meta( $post_id, '_uas_schema_types', true );

        if ( empty( $selected_types ) || ! is_array( $selected_types ) ) {
            return array();
        }

        $nodes = array();

        foreach ( $selected_types as $type ) {
            $node = $this->build_node_for_type( $type, $post_id, $post );
            if ( $node ) {
                // Conflict detection: skip Product if Rank Math or Yoast are active and outputting product schema.
                if ( 'product' === $type && $this->conflict_detected( $type ) ) {
                    continue;
                }
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    /**
     * Build a single schema node for a given type.
     *
     * @param string   $type    Schema type key.
     * @param int      $post_id Post ID.
     * @param \WP_Post $post    Post object.
     * @return array|null
     */
    private function build_node_for_type( $type, $post_id, $post ) {
        $meta_prefix = '_uas_schema_' . $type . '_';

        switch ( $type ) {
            case 'product':
                $props = $this->get_post_meta_group( $post_id, $meta_prefix );
                // Auto-fill from post if not overridden.
                if ( empty( $props['name'] ) ) {
                    $props['name'] = get_the_title( $post_id );
                }
                if ( empty( $props['description'] ) ) {
                    $props['description'] = get_the_excerpt( $post );
                }
                // Load additional properties repeater.
                $props['additional_properties'] = get_post_meta( $post_id, '_uas_schema_product_additional_properties', true ) ?: array();
                return $this->builder->build_product( $props );

            case 'faqpage':
                $props         = array();
                $props['faqs'] = get_post_meta( $post_id, '_uas_schema_faqpage_faqs', true ) ?: array();
                return $this->builder->build_faq( $props );

            case 'article':
                $props = $this->get_post_meta_group( $post_id, $meta_prefix );
                if ( empty( $props['headline'] ) ) {
                    $props['headline'] = get_the_title( $post_id );
                }
                if ( empty( $props['date_published'] ) ) {
                    $props['date_published'] = get_post_field( 'post_date', $post_id, 'raw' );
                }
                if ( empty( $props['date_modified'] ) ) {
                    $props['date_modified'] = get_post_field( 'post_modified', $post_id, 'raw' );
                }
                return $this->builder->build_article( $props );

            case 'review':
                $props = $this->get_post_meta_group( $post_id, $meta_prefix );
                return $this->builder->build_review( $props );

            case 'aggregaterating':
                $props = $this->get_post_meta_group( $post_id, $meta_prefix );
                return $this->builder->build_aggregate_rating( $props );

            case 'itemlist':
                $props          = array();
                $props['items'] = get_post_meta( $post_id, '_uas_schema_itemlist_items', true ) ?: array();
                return $this->builder->build_itemlist( $props );

            case 'localbusiness':
                $props = $this->get_post_meta_group( $post_id, $meta_prefix );
                return $this->builder->build_local_business( $props );

            case 'webpage':
                $props = $this->get_post_meta_group( $post_id, $meta_prefix );
                if ( empty( $props['name'] ) ) {
                    $props['name'] = get_the_title( $post_id );
                }
                if ( empty( $props['description'] ) ) {
                    $props['description'] = get_the_excerpt( $post );
                }
                if ( empty( $props['url'] ) ) {
                    $props['url'] = get_permalink( $post_id );
                }
                return $this->builder->build_webpage( $props );

            default:
                return apply_filters( 'uas_schema_build_custom_node', null, $type, $post_id, $post );
        }
    }

    /**
     * Retrieve all post meta keys matching a prefix into an associative array.
     *
     * @param int    $post_id Post ID.
     * @param string $prefix  Meta key prefix.
     * @return array
     */
    private function get_post_meta_group( $post_id, $prefix ) {
        $all_meta = get_post_meta( $post_id );
        $data     = array();

        foreach ( $all_meta as $key => $values ) {
            if ( 0 === strpos( $key, $prefix ) ) {
                $field        = substr( $key, strlen( $prefix ) );
                $data[ $field ] = maybe_unserialize( $values[0] );
            }
        }

        return $data;
    }

    /**
     * Detect potential schema conflicts with other SEO plugins for a given type.
     *
     * @param string $type Schema type key.
     * @return bool True if a conflict is detected and this type should be skipped.
     */
    private function conflict_detected( $type ) {
        if ( 'product' !== $type ) {
            return false;
        }

        // If Rank Math or Yoast is active, they may already output Product schema.
        if ( uas_schema_rankmath_active() || uas_schema_yoast_active() ) {
            return apply_filters( 'uas_schema_skip_product_conflict', true );
        }

        return false;
    }
}
