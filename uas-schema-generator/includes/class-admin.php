<?php
/**
 * Admin class – meta box registration, rendering, saving, settings page, script/style enqueue.
 *
 * @package UAS_Schema_Generator
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class UAS_Schema_Admin
 */
class UAS_Schema_Admin {

    /**
     * Nonce action name.
     */
    const NONCE_ACTION = 'uas_schema_save_meta';

    /**
     * Nonce field name.
     */
    const NONCE_FIELD = 'uas_schema_nonce';

    /**
     * Constructor – register all admin hooks.
     */
    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'register_meta_box' ) );
        add_action( 'save_post', array( $this, 'save_meta_box' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    // =========================================================================
    // Asset Enqueueing
    // =========================================================================

    /**
     * Enqueue admin scripts and styles only on post edit screens and plugin settings page.
     *
     * @param string $hook Current admin page hook.
     */
    public function enqueue_assets( $hook ) {
        $valid_hooks = array( 'post.php', 'post-new.php', 'settings_page_uas-schema-generator' );
        if ( ! in_array( $hook, $valid_hooks, true ) ) {
            return;
        }

        wp_enqueue_style(
            'uas-schema-admin',
            UAS_SCHEMA_PLUGIN_URL . 'assets/admin.css',
            array(),
            UAS_SCHEMA_VERSION
        );

        wp_enqueue_script(
            'uas-schema-admin',
            UAS_SCHEMA_PLUGIN_URL . 'assets/admin.js',
            array( 'jquery' ),
            UAS_SCHEMA_VERSION,
            true
        );

        // Pass data to JS.
        wp_localize_script( 'uas-schema-admin', 'uasSchema', array(
            'addFaq'      => esc_html__( 'Add FAQ', 'uas-schema-generator' ),
            'addItem'     => esc_html__( 'Add Item', 'uas-schema-generator' ),
            'addProperty' => esc_html__( 'Add Property', 'uas-schema-generator' ),
            'remove'      => esc_html__( 'Remove', 'uas-schema-generator' ),
        ) );
    }

    // =========================================================================
    // Meta Box
    // =========================================================================

    /**
     * Register the meta box on posts, pages, and product CPT.
     */
    public function register_meta_box() {
        $post_types = apply_filters( 'uas_schema_meta_box_post_types', array( 'post', 'page', 'product' ) );
        foreach ( $post_types as $post_type ) {
            add_meta_box(
                'uas_schema_meta_box',
                esc_html__( 'Advanced Custom Schema Settings', 'uas-schema-generator' ),
                array( $this, 'render_meta_box' ),
                $post_type,
                'normal',
                'high'
            );
        }
    }

    /**
     * Render the meta box HTML.
     *
     * @param \WP_Post $post Post object.
     */
    public function render_meta_box( $post ) {
        wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

        $post_id       = $post->ID;
        $enabled       = (bool) get_post_meta( $post_id, '_uas_schema_enabled', true );
        $schema_types  = get_post_meta( $post_id, '_uas_schema_types', true ) ?: array();

        $available_types = $this->get_available_schema_types();
        ?>
        <div class="uas-schema-wrap">

            <!-- Enable toggle -->
            <div class="uas-schema-row uas-schema-enable-row">
                <label>
                    <input type="checkbox" name="uas_schema_enabled" value="1" <?php checked( $enabled ); ?> />
                    <?php esc_html_e( 'Enable Schema for this Page', 'uas-schema-generator' ); ?>
                </label>
            </div>

            <!-- Schema type multi-select -->
            <div class="uas-schema-row">
                <label class="uas-schema-label"><?php esc_html_e( 'Schema Types', 'uas-schema-generator' ); ?></label>
                <div class="uas-schema-type-list">
                    <?php foreach ( $available_types as $type_key => $type_label ) : ?>
                        <label class="uas-schema-type-option">
                            <input
                                type="checkbox"
                                name="uas_schema_types[]"
                                value="<?php echo esc_attr( $type_key ); ?>"
                                class="uas-schema-type-checkbox"
                                data-type="<?php echo esc_attr( $type_key ); ?>"
                                <?php checked( in_array( $type_key, $schema_types, true ) ); ?>
                            />
                            <?php echo esc_html( $type_label ); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Per-type field sections -->
            <?php foreach ( $available_types as $type_key => $type_label ) : ?>
                <div
                    class="uas-schema-section"
                    id="uas-section-<?php echo esc_attr( $type_key ); ?>"
                    style="<?php echo in_array( $type_key, $schema_types, true ) ? '' : 'display:none;'; ?>"
                >
                    <div class="uas-schema-section-header" data-section="<?php echo esc_attr( $type_key ); ?>">
                        <span><?php echo esc_html( $type_label ); ?> <?php esc_html_e( 'Schema', 'uas-schema-generator' ); ?></span>
                        <span class="uas-toggle-icon">&#9650;</span>
                    </div>
                    <div class="uas-schema-section-body">
                        <?php $this->render_schema_fields( $type_key, $post_id ); ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- Live JSON preview -->
            <div class="uas-schema-row uas-preview-row">
                <label class="uas-schema-label"><?php esc_html_e( 'Live JSON-LD Preview', 'uas-schema-generator' ); ?></label>
                <textarea id="uas-json-preview" class="uas-json-preview" readonly rows="12"></textarea>
            </div>

        </div><!-- .uas-schema-wrap -->
        <?php
    }

    /**
     * Render the fields for a specific schema type.
     *
     * @param string $type    Schema type key.
     * @param int    $post_id Post ID.
     */
    private function render_schema_fields( $type, $post_id ) {
        $prefix = '_uas_schema_' . $type . '_';

        switch ( $type ) {
            case 'product':
                $this->render_product_fields( $post_id, $prefix );
                break;
            case 'faqpage':
                $this->render_faq_fields( $post_id );
                break;
            case 'article':
                $this->render_article_fields( $post_id, $prefix );
                break;
            case 'review':
                $this->render_review_fields( $post_id, $prefix );
                break;
            case 'aggregaterating':
                $this->render_aggregate_rating_fields( $post_id, $prefix );
                break;
            case 'itemlist':
                $this->render_itemlist_fields( $post_id );
                break;
            case 'localbusiness':
                $this->render_local_business_fields( $post_id, $prefix );
                break;
            case 'webpage':
                $this->render_webpage_fields( $post_id, $prefix );
                break;
            default:
                do_action( 'uas_schema_render_custom_fields', $type, $post_id );
        }
    }

    /**
     * Render Product schema fields.
     */
    private function render_product_fields( $post_id, $prefix ) {
        $name         = get_post_meta( $post_id, $prefix . 'name', true ) ?: get_the_title( $post_id );
        $description  = get_post_meta( $post_id, $prefix . 'description', true ) ?: get_the_excerpt( get_post( $post_id ) );
        $brand        = get_post_meta( $post_id, $prefix . 'brand', true );
        $price        = get_post_meta( $post_id, $prefix . 'price', true );
        $currency     = get_post_meta( $post_id, $prefix . 'currency', true ) ?: 'USD';
        $sku          = get_post_meta( $post_id, $prefix . 'sku', true );
        $availability = get_post_meta( $post_id, $prefix . 'availability', true ) ?: 'InStock';
        $rating       = get_post_meta( $post_id, $prefix . 'rating_value', true );
        $review_count = get_post_meta( $post_id, $prefix . 'review_count', true );
        $image        = get_post_meta( $post_id, $prefix . 'image', true );
        $add_props    = get_post_meta( $post_id, '_uas_schema_product_additional_properties', true ) ?: array();

        $availabilities = array( 'InStock', 'OutOfStock', 'PreOrder', 'Discontinued', 'LimitedAvailability', 'OnlineOnly' );

        $this->field_text( 'uas_schema_product_name', $name, __( 'Product Name', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_product_description', $description, __( 'Description', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_product_brand', $brand, __( 'Brand Name', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_product_price', $price, __( 'Price', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_product_currency', $currency, __( 'Currency (e.g. USD)', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_product_sku', $sku, __( 'SKU', 'uas-schema-generator' ) );
        $this->field_select( 'uas_schema_product_availability', $availability, __( 'Availability', 'uas-schema-generator' ), $availabilities );
        $this->field_text( 'uas_schema_product_rating_value', $rating, __( 'Rating Value (1-5)', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_product_review_count', $review_count, __( 'Review Count', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_product_image', $image, __( 'Image URL', 'uas-schema-generator' ) );

        // AdditionalProperty repeater.
        ?>
        <div class="uas-schema-row">
            <label class="uas-schema-label"><?php esc_html_e( 'Additional Properties', 'uas-schema-generator' ); ?></label>
            <div id="uas-product-props-repeater" class="uas-repeater">
                <?php foreach ( $add_props as $i => $prop ) : ?>
                    <div class="uas-repeater-row">
                        <input type="text" name="uas_schema_product_additional_properties[<?php echo esc_attr( $i ); ?>][name]"
                            value="<?php echo esc_attr( $prop['name'] ?? '' ); ?>"
                            placeholder="<?php esc_attr_e( 'Feature Name', 'uas-schema-generator' ); ?>" class="widefat" />
                        <input type="text" name="uas_schema_product_additional_properties[<?php echo esc_attr( $i ); ?>][value]"
                            value="<?php echo esc_attr( $prop['value'] ?? '' ); ?>"
                            placeholder="<?php esc_attr_e( 'Feature Value', 'uas-schema-generator' ); ?>" class="widefat" />
                        <button type="button" class="button uas-remove-row"><?php esc_html_e( 'Remove', 'uas-schema-generator' ); ?></button>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="button uas-add-row" data-target="uas-product-props-repeater" data-type="prop">
                <?php esc_html_e( 'Add More', 'uas-schema-generator' ); ?>
            </button>
        </div>
        <?php
    }

    /**
     * Render FAQ schema fields.
     */
    private function render_faq_fields( $post_id ) {
        $faqs = get_post_meta( $post_id, '_uas_schema_faqpage_faqs', true ) ?: array();
        ?>
        <div class="uas-schema-row">
            <label class="uas-schema-label"><?php esc_html_e( 'FAQ Items', 'uas-schema-generator' ); ?></label>
            <div id="uas-faq-repeater" class="uas-repeater">
                <?php foreach ( $faqs as $i => $faq ) : ?>
                    <div class="uas-repeater-row uas-faq-row">
                        <input type="text" name="uas_schema_faqpage_faqs[<?php echo esc_attr( $i ); ?>][question]"
                            value="<?php echo esc_attr( $faq['question'] ?? '' ); ?>"
                            placeholder="<?php esc_attr_e( 'Question', 'uas-schema-generator' ); ?>" class="widefat" />
                        <textarea name="uas_schema_faqpage_faqs[<?php echo esc_attr( $i ); ?>][answer]"
                            placeholder="<?php esc_attr_e( 'Answer', 'uas-schema-generator' ); ?>"
                            class="widefat" rows="3"><?php echo esc_textarea( $faq['answer'] ?? '' ); ?></textarea>
                        <button type="button" class="button uas-remove-row"><?php esc_html_e( 'Remove', 'uas-schema-generator' ); ?></button>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="button uas-add-row" data-target="uas-faq-repeater" data-type="faq">
                <?php esc_html_e( 'Add FAQ', 'uas-schema-generator' ); ?>
            </button>
        </div>
        <?php
    }

    /**
     * Render Article schema fields.
     */
    private function render_article_fields( $post_id, $prefix ) {
        $headline       = get_post_meta( $post_id, $prefix . 'headline', true ) ?: get_the_title( $post_id );
        $author         = get_post_meta( $post_id, $prefix . 'author', true );
        $publisher_name = get_post_meta( $post_id, $prefix . 'publisher_name', true );
        $publisher_logo = get_post_meta( $post_id, $prefix . 'publisher_logo', true );
        $date_published = get_post_meta( $post_id, $prefix . 'date_published', true ) ?: get_post_field( 'post_date', $post_id, 'raw' );
        $date_modified  = get_post_meta( $post_id, $prefix . 'date_modified', true ) ?: get_post_field( 'post_modified', $post_id, 'raw' );
        $image          = get_post_meta( $post_id, $prefix . 'image', true );
        $description    = get_post_meta( $post_id, $prefix . 'description', true );

        $this->field_text( 'uas_schema_article_headline', $headline, __( 'Headline', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_article_author', $author, __( 'Author Name', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_article_publisher_name', $publisher_name, __( 'Publisher Name', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_article_publisher_logo', $publisher_logo, __( 'Publisher Logo URL', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_article_date_published', $date_published, __( 'Date Published', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_article_date_modified', $date_modified, __( 'Date Modified', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_article_image', $image, __( 'Image URL', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_article_description', $description, __( 'Description', 'uas-schema-generator' ) );
    }

    /**
     * Render Review schema fields.
     */
    private function render_review_fields( $post_id, $prefix ) {
        $reviewer_name  = get_post_meta( $post_id, $prefix . 'reviewer_name', true );
        $rating_value   = get_post_meta( $post_id, $prefix . 'rating_value', true );
        $review_body    = get_post_meta( $post_id, $prefix . 'review_body', true );
        $date_published = get_post_meta( $post_id, $prefix . 'date_published', true );

        $this->field_text( 'uas_schema_review_reviewer_name', $reviewer_name, __( 'Reviewer Name', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_review_rating_value', $rating_value, __( 'Rating Value (1-5)', 'uas-schema-generator' ) );
        $this->field_textarea( 'uas_schema_review_review_body', $review_body, __( 'Review Body', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_review_date_published', $date_published, __( 'Date Published', 'uas-schema-generator' ) );
    }

    /**
     * Render AggregateRating schema fields.
     */
    private function render_aggregate_rating_fields( $post_id, $prefix ) {
        $item_reviewed = get_post_meta( $post_id, $prefix . 'item_reviewed', true );
        $rating_value  = get_post_meta( $post_id, $prefix . 'rating_value', true );
        $best_rating   = get_post_meta( $post_id, $prefix . 'best_rating', true ) ?: '5';
        $worst_rating  = get_post_meta( $post_id, $prefix . 'worst_rating', true ) ?: '1';
        $rating_count  = get_post_meta( $post_id, $prefix . 'rating_count', true );

        $this->field_text( 'uas_schema_aggregaterating_item_reviewed', $item_reviewed, __( 'Item Reviewed Name', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_aggregaterating_rating_value', $rating_value, __( 'Rating Value (1-5)', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_aggregaterating_best_rating', $best_rating, __( 'Best Rating', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_aggregaterating_worst_rating', $worst_rating, __( 'Worst Rating', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_aggregaterating_rating_count', $rating_count, __( 'Rating Count', 'uas-schema-generator' ) );
    }

    /**
     * Render ItemList schema fields.
     */
    private function render_itemlist_fields( $post_id ) {
        $items = get_post_meta( $post_id, '_uas_schema_itemlist_items', true ) ?: array();
        ?>
        <div class="uas-schema-row">
            <label class="uas-schema-label"><?php esc_html_e( 'Comparison Items', 'uas-schema-generator' ); ?></label>
            <div id="uas-itemlist-repeater" class="uas-repeater">
                <?php foreach ( $items as $i => $item ) : ?>
                    <div class="uas-repeater-row uas-itemlist-row">
                        <input type="text" name="uas_schema_itemlist_items[<?php echo esc_attr( $i ); ?>][name]"
                            value="<?php echo esc_attr( $item['name'] ?? '' ); ?>"
                            placeholder="<?php esc_attr_e( 'Name', 'uas-schema-generator' ); ?>" class="widefat" />
                        <input type="url" name="uas_schema_itemlist_items[<?php echo esc_attr( $i ); ?>][url]"
                            value="<?php echo esc_attr( $item['url'] ?? '' ); ?>"
                            placeholder="<?php esc_attr_e( 'URL', 'uas-schema-generator' ); ?>" class="widefat" />
                        <input type="url" name="uas_schema_itemlist_items[<?php echo esc_attr( $i ); ?>][image]"
                            value="<?php echo esc_attr( $item['image'] ?? '' ); ?>"
                            placeholder="<?php esc_attr_e( 'Image URL', 'uas-schema-generator' ); ?>" class="widefat" />
                        <button type="button" class="button uas-remove-row"><?php esc_html_e( 'Remove', 'uas-schema-generator' ); ?></button>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="button uas-add-row" data-target="uas-itemlist-repeater" data-type="itemlist">
                <?php esc_html_e( 'Add Item', 'uas-schema-generator' ); ?>
            </button>
        </div>
        <?php
    }

    /**
     * Render LocalBusiness schema fields.
     */
    private function render_local_business_fields( $post_id, $prefix ) {
        $fields = array(
            'name'        => __( 'Business Name', 'uas-schema-generator' ),
            'logo'        => __( 'Logo URL', 'uas-schema-generator' ),
            'address'     => __( 'Address', 'uas-schema-generator' ),
            'city'        => __( 'City', 'uas-schema-generator' ),
            'region'      => __( 'Region / State', 'uas-schema-generator' ),
            'postal_code' => __( 'Postal Code', 'uas-schema-generator' ),
            'country'     => __( 'Country', 'uas-schema-generator' ),
            'phone'       => __( 'Phone', 'uas-schema-generator' ),
            'website'     => __( 'Website', 'uas-schema-generator' ),
        );
        foreach ( $fields as $field_key => $label ) {
            $value = get_post_meta( $post_id, $prefix . $field_key, true );
            $this->field_text( 'uas_schema_localbusiness_' . $field_key, $value, $label );
        }
    }

    /**
     * Render WebPage schema fields.
     */
    private function render_webpage_fields( $post_id, $prefix ) {
        $name        = get_post_meta( $post_id, $prefix . 'name', true ) ?: get_the_title( $post_id );
        $description = get_post_meta( $post_id, $prefix . 'description', true ) ?: get_the_excerpt( get_post( $post_id ) );
        $url         = get_post_meta( $post_id, $prefix . 'url', true ) ?: get_permalink( $post_id );

        $this->field_text( 'uas_schema_webpage_name', $name, __( 'Page Name', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_webpage_description', $description, __( 'Description', 'uas-schema-generator' ) );
        $this->field_text( 'uas_schema_webpage_url', $url, __( 'URL', 'uas-schema-generator' ) );
    }

    // =========================================================================
    // Field rendering helpers
    // =========================================================================

    /**
     * Render a single-line text input field row.
     */
    private function field_text( $name, $value, $label ) {
        ?>
        <div class="uas-schema-row">
            <label class="uas-schema-label" for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label>
            <input
                type="text"
                id="<?php echo esc_attr( $name ); ?>"
                name="<?php echo esc_attr( $name ); ?>"
                value="<?php echo esc_attr( $value ); ?>"
                class="widefat uas-schema-field"
            />
        </div>
        <?php
    }

    /**
     * Render a textarea field row.
     */
    private function field_textarea( $name, $value, $label ) {
        ?>
        <div class="uas-schema-row">
            <label class="uas-schema-label" for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label>
            <textarea
                id="<?php echo esc_attr( $name ); ?>"
                name="<?php echo esc_attr( $name ); ?>"
                class="widefat uas-schema-field"
                rows="4"
            ><?php echo esc_textarea( $value ); ?></textarea>
        </div>
        <?php
    }

    /**
     * Render a select dropdown field row.
     */
    private function field_select( $name, $value, $label, $options ) {
        ?>
        <div class="uas-schema-row">
            <label class="uas-schema-label" for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label>
            <select id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" class="uas-schema-field">
                <?php foreach ( $options as $option ) : ?>
                    <option value="<?php echo esc_attr( $option ); ?>" <?php selected( $value, $option ); ?>>
                        <?php echo esc_html( $option ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php
    }

    // =========================================================================
    // Meta Box Save
    // =========================================================================

    /**
     * Save meta box data on post save.
     *
     * @param int $post_id Post ID.
     */
    public function save_meta_box( $post_id ) {
        // Verify nonce.
        if ( ! isset( $_POST[ self::NONCE_FIELD ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ), self::NONCE_ACTION ) ) {
            return;
        }

        // Capability check.
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // Skip auto-saves and revisions.
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( wp_is_post_revision( $post_id ) ) {
            return;
        }

        // Save enable toggle.
        $enabled = isset( $_POST['uas_schema_enabled'] ) ? 1 : 0;
        update_post_meta( $post_id, '_uas_schema_enabled', $enabled );

        // Save selected schema types.
        $types = array();
        if ( isset( $_POST['uas_schema_types'] ) && is_array( $_POST['uas_schema_types'] ) ) {
            $allowed_types = array_keys( $this->get_available_schema_types() );
            foreach ( $_POST['uas_schema_types'] as $type ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
                $type = sanitize_key( $type );
                if ( in_array( $type, $allowed_types, true ) ) {
                    $types[] = $type;
                }
            }
        }
        update_post_meta( $post_id, '_uas_schema_types', $types );

        // Save individual schema type fields.
        $this->save_product_fields( $post_id );
        $this->save_faq_fields( $post_id );
        $this->save_article_fields( $post_id );
        $this->save_review_fields( $post_id );
        $this->save_aggregate_rating_fields( $post_id );
        $this->save_itemlist_fields( $post_id );
        $this->save_local_business_fields( $post_id );
        $this->save_webpage_fields( $post_id );

        do_action( 'uas_schema_save_meta', $post_id );
    }

    /**
     * Save Product schema fields.
     */
    private function save_product_fields( $post_id ) {
        $text_fields = array( 'name', 'description', 'brand', 'price', 'currency', 'sku', 'availability', 'image' );
        foreach ( $text_fields as $field ) {
            $key = 'uas_schema_product_' . $field;
            if ( isset( $_POST[ $key ] ) ) {
                $value = in_array( $field, array( 'image' ), true )
                    ? uas_schema_sanitize_url( $_POST[ $key ] ) // phpcs:ignore
                    : uas_schema_sanitize_text( $_POST[ $key ] ); // phpcs:ignore
                update_post_meta( $post_id, '_uas_schema_product_' . $field, $value );
            }
        }

        // Numeric fields.
        foreach ( array( 'rating_value', 'review_count' ) as $field ) {
            $key = 'uas_schema_product_' . $field;
            if ( isset( $_POST[ $key ] ) ) {
                $value = 'rating_value' === $field
                    ? uas_schema_sanitize_rating( $_POST[ $key ] ) // phpcs:ignore
                    : uas_schema_sanitize_int( $_POST[ $key ] ); // phpcs:ignore
                update_post_meta( $post_id, '_uas_schema_product_' . $field, $value );
            }
        }

        // Additional properties repeater.
        $add_props = array();
        if ( isset( $_POST['uas_schema_product_additional_properties'] ) && is_array( $_POST['uas_schema_product_additional_properties'] ) ) {
            foreach ( $_POST['uas_schema_product_additional_properties'] as $prop ) { // phpcs:ignore
                $name  = uas_schema_sanitize_text( $prop['name'] ?? '' );
                $value = uas_schema_sanitize_text( $prop['value'] ?? '' );
                if ( $name !== '' ) {
                    $add_props[] = array( 'name' => $name, 'value' => $value );
                }
            }
        }
        update_post_meta( $post_id, '_uas_schema_product_additional_properties', $add_props );
    }

    /**
     * Save FAQ schema fields.
     */
    private function save_faq_fields( $post_id ) {
        $faqs = array();
        if ( isset( $_POST['uas_schema_faqpage_faqs'] ) && is_array( $_POST['uas_schema_faqpage_faqs'] ) ) {
            foreach ( $_POST['uas_schema_faqpage_faqs'] as $faq ) { // phpcs:ignore
                $question = uas_schema_sanitize_text( $faq['question'] ?? '' );
                $answer   = uas_schema_sanitize_text( $faq['answer'] ?? '' );
                if ( $question !== '' ) {
                    $faqs[] = array( 'question' => $question, 'answer' => $answer );
                }
            }
        }
        update_post_meta( $post_id, '_uas_schema_faqpage_faqs', $faqs );
    }

    /**
     * Save Article schema fields.
     */
    private function save_article_fields( $post_id ) {
        $text_fields = array( 'headline', 'author', 'publisher_name', 'publisher_logo', 'date_published', 'date_modified', 'description' );
        foreach ( $text_fields as $field ) {
            $key = 'uas_schema_article_' . $field;
            if ( isset( $_POST[ $key ] ) ) {
                $value = in_array( $field, array( 'publisher_logo' ), true )
                    ? uas_schema_sanitize_url( $_POST[ $key ] ) // phpcs:ignore
                    : uas_schema_sanitize_text( $_POST[ $key ] ); // phpcs:ignore
                update_post_meta( $post_id, '_uas_schema_article_' . $field, $value );
            }
        }
        // Image URL.
        if ( isset( $_POST['uas_schema_article_image'] ) ) {
            update_post_meta( $post_id, '_uas_schema_article_image', uas_schema_sanitize_url( $_POST['uas_schema_article_image'] ) ); // phpcs:ignore
        }
    }

    /**
     * Save Review schema fields.
     */
    private function save_review_fields( $post_id ) {
        $fields = array( 'reviewer_name', 'review_body', 'date_published' );
        foreach ( $fields as $field ) {
            $key = 'uas_schema_review_' . $field;
            if ( isset( $_POST[ $key ] ) ) {
                $value = 'review_body' === $field
                    ? uas_schema_sanitize_rich_text( $_POST[ $key ] ) // phpcs:ignore
                    : uas_schema_sanitize_text( $_POST[ $key ] ); // phpcs:ignore
                update_post_meta( $post_id, '_uas_schema_review_' . $field, $value );
            }
        }
        if ( isset( $_POST['uas_schema_review_rating_value'] ) ) {
            update_post_meta( $post_id, '_uas_schema_review_rating_value', uas_schema_sanitize_rating( $_POST['uas_schema_review_rating_value'] ) ); // phpcs:ignore
        }
    }

    /**
     * Save AggregateRating schema fields.
     */
    private function save_aggregate_rating_fields( $post_id ) {
        $text_fields = array( 'item_reviewed' );
        foreach ( $text_fields as $field ) {
            $key = 'uas_schema_aggregaterating_' . $field;
            if ( isset( $_POST[ $key ] ) ) {
                update_post_meta( $post_id, '_uas_schema_aggregaterating_' . $field, uas_schema_sanitize_text( $_POST[ $key ] ) ); // phpcs:ignore
            }
        }
        $float_fields = array( 'rating_value', 'best_rating', 'worst_rating' );
        foreach ( $float_fields as $field ) {
            $key = 'uas_schema_aggregaterating_' . $field;
            if ( isset( $_POST[ $key ] ) ) {
                update_post_meta( $post_id, '_uas_schema_aggregaterating_' . $field, uas_schema_sanitize_float( $_POST[ $key ] ) ); // phpcs:ignore
            }
        }
        if ( isset( $_POST['uas_schema_aggregaterating_rating_count'] ) ) {
            update_post_meta( $post_id, '_uas_schema_aggregaterating_rating_count', uas_schema_sanitize_int( $_POST['uas_schema_aggregaterating_rating_count'] ) ); // phpcs:ignore
        }
    }

    /**
     * Save ItemList schema fields.
     */
    private function save_itemlist_fields( $post_id ) {
        $items = array();
        if ( isset( $_POST['uas_schema_itemlist_items'] ) && is_array( $_POST['uas_schema_itemlist_items'] ) ) {
            foreach ( $_POST['uas_schema_itemlist_items'] as $item ) { // phpcs:ignore
                $name  = uas_schema_sanitize_text( $item['name'] ?? '' );
                $url   = uas_schema_sanitize_url( $item['url'] ?? '' );
                $image = uas_schema_sanitize_url( $item['image'] ?? '' );
                if ( $name !== '' ) {
                    $items[] = array( 'name' => $name, 'url' => $url, 'image' => $image );
                }
            }
        }
        update_post_meta( $post_id, '_uas_schema_itemlist_items', $items );
    }

    /**
     * Save LocalBusiness schema fields.
     */
    private function save_local_business_fields( $post_id ) {
        $text_fields = array( 'name', 'address', 'city', 'region', 'postal_code', 'country', 'phone' );
        foreach ( $text_fields as $field ) {
            $key = 'uas_schema_localbusiness_' . $field;
            if ( isset( $_POST[ $key ] ) ) {
                update_post_meta( $post_id, '_uas_schema_localbusiness_' . $field, uas_schema_sanitize_text( $_POST[ $key ] ) ); // phpcs:ignore
            }
        }
        $url_fields = array( 'logo', 'website' );
        foreach ( $url_fields as $field ) {
            $key = 'uas_schema_localbusiness_' . $field;
            if ( isset( $_POST[ $key ] ) ) {
                update_post_meta( $post_id, '_uas_schema_localbusiness_' . $field, uas_schema_sanitize_url( $_POST[ $key ] ) ); // phpcs:ignore
            }
        }
    }

    /**
     * Save WebPage schema fields.
     */
    private function save_webpage_fields( $post_id ) {
        $fields = array( 'name', 'description' );
        foreach ( $fields as $field ) {
            $key = 'uas_schema_webpage_' . $field;
            if ( isset( $_POST[ $key ] ) ) {
                update_post_meta( $post_id, '_uas_schema_webpage_' . $field, uas_schema_sanitize_text( $_POST[ $key ] ) ); // phpcs:ignore
            }
        }
        if ( isset( $_POST['uas_schema_webpage_url'] ) ) {
            update_post_meta( $post_id, '_uas_schema_webpage_url', uas_schema_sanitize_url( $_POST['uas_schema_webpage_url'] ) ); // phpcs:ignore
        }
    }

    // =========================================================================
    // Settings Page
    // =========================================================================

    /**
     * Add settings page under Dashboard → Settings.
     */
    public function add_settings_page() {
        add_options_page(
            esc_html__( 'UAS Schema Generator', 'uas-schema-generator' ),
            esc_html__( 'UAS Schema Generator', 'uas-schema-generator' ),
            'manage_options',
            'uas-schema-generator',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Register settings using WordPress Settings API.
     */
    public function register_settings() {
        register_setting(
            'uas_schema_settings_group',
            'uas_schema_settings',
            array( $this, 'sanitize_settings' )
        );

        add_settings_section(
            'uas_schema_main_section',
            esc_html__( 'General Settings', 'uas-schema-generator' ),
            '__return_false',
            'uas-schema-generator'
        );

        $fields = array(
            'globally_disable' => __( 'Globally Disable Plugin', 'uas-schema-generator' ),
            'debug_mode'       => __( 'Enable Debug Mode', 'uas-schema-generator' ),
            'minify_json'      => __( 'Minify JSON Output', 'uas-schema-generator' ),
        );

        foreach ( $fields as $field_id => $label ) {
            add_settings_field(
                'uas_schema_' . $field_id,
                esc_html( $label ),
                array( $this, 'render_settings_checkbox' ),
                'uas-schema-generator',
                'uas_schema_main_section',
                array( 'field_id' => $field_id )
            );
        }
    }

    /**
     * Sanitize settings on save.
     *
     * @param array $input Raw settings input.
     * @return array
     */
    public function sanitize_settings( $input ) {
        return array(
            'globally_disable' => ! empty( $input['globally_disable'] ) ? 1 : 0,
            'debug_mode'       => ! empty( $input['debug_mode'] ) ? 1 : 0,
            'minify_json'      => ! empty( $input['minify_json'] ) ? 1 : 0,
        );
    }

    /**
     * Render a settings checkbox field.
     *
     * @param array $args Field arguments.
     */
    public function render_settings_checkbox( $args ) {
        $settings = uas_schema_get_settings();
        $field_id = $args['field_id'];
        $checked  = ! empty( $settings[ $field_id ] );
        ?>
        <input
            type="checkbox"
            id="uas_schema_<?php echo esc_attr( $field_id ); ?>"
            name="uas_schema_settings[<?php echo esc_attr( $field_id ); ?>]"
            value="1"
            <?php checked( $checked ); ?>
        />
        <?php
    }

    /**
     * Render the settings page.
     */
    public function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap uas-settings-wrap">
            <h1><?php esc_html_e( 'UAS Schema Generator Settings', 'uas-schema-generator' ); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( 'uas_schema_settings_group' );
                do_settings_sections( 'uas-schema-generator' );
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    // =========================================================================
    // Utility
    // =========================================================================

    /**
     * Return available schema types with labels.
     *
     * @return array
     */
    private function get_available_schema_types() {
        $types = array(
            'product'          => __( 'Product', 'uas-schema-generator' ),
            'faqpage'          => __( 'FAQPage', 'uas-schema-generator' ),
            'article'          => __( 'Article', 'uas-schema-generator' ),
            'review'           => __( 'Review', 'uas-schema-generator' ),
            'aggregaterating'  => __( 'AggregateRating', 'uas-schema-generator' ),
            'itemlist'         => __( 'ItemList (Comparison)', 'uas-schema-generator' ),
            'localbusiness'    => __( 'LocalBusiness', 'uas-schema-generator' ),
            'webpage'          => __( 'WebPage (Default Wrapper)', 'uas-schema-generator' ),
        );
        return apply_filters( 'uas_schema_available_types', $types );
    }
}
