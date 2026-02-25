/**
 * UAS Schema Generator – Admin JavaScript
 *
 * Handles:
 *  - Collapsible schema sections
 *  - Conditional visibility of sections based on selected types
 *  - Repeater fields (FAQ, AdditionalProperty, ItemList)
 *  - Live JSON-LD preview
 */
( function ( $ ) {
    'use strict';

    // =========================================================================
    // Collapsible section toggle
    // =========================================================================

    $( document ).on( 'click', '.uas-schema-section-header', function () {
        var $body = $( this ).next( '.uas-schema-section-body' );
        var $icon = $( this ).find( '.uas-toggle-icon' );
        $body.slideToggle( 200, function () {
            $icon.html( $body.is( ':visible' ) ? '&#9650;' : '&#9660;' );
        } );
    } );

    // =========================================================================
    // Show / hide schema sections based on type checkboxes
    // =========================================================================

    $( document ).on( 'change', '.uas-schema-type-checkbox', function () {
        var type    = $( this ).data( 'type' );
        var $section = $( '#uas-section-' + type );

        if ( $( this ).is( ':checked' ) ) {
            $section.slideDown( 200 );
        } else {
            $section.slideUp( 200 );
        }

        refreshPreview();
    } );

    // =========================================================================
    // Repeater: generic remove handler
    // =========================================================================

    $( document ).on( 'click', '.uas-remove-row', function () {
        $( this ).closest( '.uas-repeater-row' ).remove();
        reindexRepeater( $( this ).closest( '.uas-repeater' ) );
        refreshPreview();
    } );

    // =========================================================================
    // Repeater: Add row handlers
    // =========================================================================

    $( document ).on( 'click', '.uas-add-row', function () {
        var target = $( this ).data( 'target' );
        var type   = $( this ).data( 'type' );
        var $repeater = $( '#' + target );
        var count  = $repeater.find( '.uas-repeater-row' ).length;
        var $row   = buildRow( type, count );

        $repeater.append( $row );
        refreshPreview();
    } );

    /**
     * Build a new repeater row based on type.
     *
     * @param {string} type  Repeater type: 'faq', 'prop', 'itemlist'.
     * @param {number} index Row index for field names.
     * @return {jQuery}
     */
    function buildRow( type, index ) {
        var $row = $( '<div class="uas-repeater-row"></div>' );
        var removeBtn = '<button type="button" class="button uas-remove-row">' + ( uasSchema.remove || 'Remove' ) + '</button>';

        if ( 'faq' === type ) {
            $row.addClass( 'uas-faq-row' );
            $row.append(
                '<input type="text" name="uas_schema_faqpage_faqs[' + index + '][question]" placeholder="Question" class="widefat" />'
            );
            $row.append(
                '<textarea name="uas_schema_faqpage_faqs[' + index + '][answer]" placeholder="Answer" class="widefat" rows="3"></textarea>'
            );
        } else if ( 'prop' === type ) {
            $row.append(
                '<input type="text" name="uas_schema_product_additional_properties[' + index + '][name]" placeholder="Feature Name" class="widefat" />'
            );
            $row.append(
                '<input type="text" name="uas_schema_product_additional_properties[' + index + '][value]" placeholder="Feature Value" class="widefat" />'
            );
        } else if ( 'itemlist' === type ) {
            $row.addClass( 'uas-itemlist-row' );
            $row.append(
                '<input type="text" name="uas_schema_itemlist_items[' + index + '][name]" placeholder="Name" class="widefat" />'
            );
            $row.append(
                '<input type="url" name="uas_schema_itemlist_items[' + index + '][url]" placeholder="URL" class="widefat" />'
            );
            $row.append(
                '<input type="url" name="uas_schema_itemlist_items[' + index + '][image]" placeholder="Image URL" class="widefat" />'
            );
        }

        $row.append( removeBtn );
        return $row;
    }

    /**
     * Re-index name attributes in a repeater after row removal.
     *
     * @param {jQuery} $repeater The repeater container.
     */
    function reindexRepeater( $repeater ) {
        $repeater.find( '.uas-repeater-row' ).each( function ( i ) {
            $( this ).find( 'input, textarea' ).each( function () {
                var name = $( this ).attr( 'name' );
                if ( name ) {
                    // Replace the numeric index in brackets.
                    $( this ).attr( 'name', name.replace( /\[\d+\]/, '[' + i + ']' ) );
                }
            } );
        } );
    }

    // =========================================================================
    // Live JSON preview
    // =========================================================================

    /**
     * Collect form data and build a preview JSON-LD object, then display it.
     */
    function refreshPreview() {
        var schema = buildPreviewSchema();
        var $preview = $( '#uas-json-preview' );

        if ( ! $preview.length ) {
            return;
        }

        try {
            $preview.val( JSON.stringify( schema, null, 2 ) );
        } catch ( e ) {
            $preview.val( '' );
        }
    }

    /**
     * Build a preview schema object from the current form state.
     *
     * @return {Object}
     */
    function buildPreviewSchema() {
        var graph = [];
        var enabled = $( 'input[name="uas_schema_enabled"]' ).is( ':checked' );

        if ( ! enabled ) {
            return { '@context': 'https://schema.org', '@graph': [] };
        }

        $( '.uas-schema-type-checkbox:checked' ).each( function () {
            var type = $( this ).data( 'type' );
            var node = buildNodePreview( type );
            if ( node ) {
                graph.push( node );
            }
        } );

        return {
            '@context': 'https://schema.org',
            '@graph'  : graph
        };
    }

    /**
     * Build a preview node for a given schema type from form fields.
     *
     * @param {string} type Schema type key.
     * @return {Object|null}
     */
    function buildNodePreview( type ) {
        switch ( type ) {
            case 'product':
                return buildProductPreview();
            case 'faqpage':
                return buildFaqPreview();
            case 'article':
                return buildArticlePreview();
            case 'review':
                return buildReviewPreview();
            case 'aggregaterating':
                return buildAggregateRatingPreview();
            case 'itemlist':
                return buildItemListPreview();
            case 'localbusiness':
                return buildLocalBusinessPreview();
            case 'webpage':
                return buildWebPagePreview();
            default:
                return null;
        }
    }

    /** Helper: get trimmed value of a named input. */
    function fieldVal( name ) {
        return $( '[name="' + name + '"]' ).val() || '';
    }

    function buildProductPreview() {
        var node = {
            '@type': 'Product',
            'name' : fieldVal( 'uas_schema_product_name' ),
        };
        var brand = fieldVal( 'uas_schema_product_brand' );
        if ( brand ) { node.brand = { '@type': 'Brand', name: brand }; }
        var price = fieldVal( 'uas_schema_product_price' );
        var currency = fieldVal( 'uas_schema_product_currency' ) || 'USD';
        var availability = fieldVal( 'uas_schema_product_availability' );
        if ( price || availability ) {
            node.offers = { '@type': 'Offer', priceCurrency: currency };
            if ( price ) { node.offers.price = parseFloat( price ) || price; }
            if ( availability ) { node.offers.availability = 'https://schema.org/' + availability; }
        }
        var sku = fieldVal( 'uas_schema_product_sku' );
        if ( sku ) { node.sku = sku; }
        var rating = fieldVal( 'uas_schema_product_rating_value' );
        var reviewCount = fieldVal( 'uas_schema_product_review_count' );
        if ( rating ) {
            node.aggregateRating = {
                '@type'     : 'AggregateRating',
                ratingValue : parseFloat( rating ) || rating,
                reviewCount : parseInt( reviewCount, 10 ) || 1
            };
        }
        var image = fieldVal( 'uas_schema_product_image' );
        if ( image ) { node.image = image; }

        // Additional properties.
        var props = [];
        $( '#uas-product-props-repeater .uas-repeater-row' ).each( function () {
            var pName  = $( this ).find( 'input:eq(0)' ).val();
            var pValue = $( this ).find( 'input:eq(1)' ).val();
            if ( pName ) {
                props.push( { '@type': 'PropertyValue', name: pName, value: pValue } );
            }
        } );
        if ( props.length ) { node.additionalProperty = props; }

        return node;
    }

    function buildFaqPreview() {
        var node = { '@type': 'FAQPage', mainEntity: [] };
        $( '#uas-faq-repeater .uas-faq-row' ).each( function () {
            var q = $( this ).find( 'input' ).val();
            var a = $( this ).find( 'textarea' ).val();
            if ( q ) {
                node.mainEntity.push( {
                    '@type'         : 'Question',
                    name            : q,
                    acceptedAnswer  : { '@type': 'Answer', text: a }
                } );
            }
        } );
        return node;
    }

    function buildArticlePreview() {
        var node = {
            '@type'  : 'Article',
            headline : fieldVal( 'uas_schema_article_headline' ),
        };
        var author = fieldVal( 'uas_schema_article_author' );
        if ( author ) { node.author = { '@type': 'Person', name: author }; }
        var pubName = fieldVal( 'uas_schema_article_publisher_name' );
        if ( pubName ) {
            var pub = { '@type': 'Organization', name: pubName };
            var logo = fieldVal( 'uas_schema_article_publisher_logo' );
            if ( logo ) { pub.logo = { '@type': 'ImageObject', url: logo }; }
            node.publisher = pub;
        }
        var datePub = fieldVal( 'uas_schema_article_date_published' );
        if ( datePub ) { node.datePublished = datePub; }
        var dateMod = fieldVal( 'uas_schema_article_date_modified' );
        if ( dateMod ) { node.dateModified = dateMod; }
        var img = fieldVal( 'uas_schema_article_image' );
        if ( img ) { node.image = img; }
        var desc = fieldVal( 'uas_schema_article_description' );
        if ( desc ) { node.description = desc; }
        return node;
    }

    function buildReviewPreview() {
        var node = { '@type': 'Review' };
        var reviewer = fieldVal( 'uas_schema_review_reviewer_name' );
        if ( reviewer ) { node.author = { '@type': 'Person', name: reviewer }; }
        var rating = fieldVal( 'uas_schema_review_rating_value' );
        if ( rating ) { node.reviewRating = { '@type': 'Rating', ratingValue: parseFloat( rating ) || rating }; }
        var body = fieldVal( 'uas_schema_review_review_body' );
        if ( body ) { node.reviewBody = body; }
        var date = fieldVal( 'uas_schema_review_date_published' );
        if ( date ) { node.datePublished = date; }
        return node;
    }

    function buildAggregateRatingPreview() {
        var node = { '@type': 'AggregateRating' };
        var item = fieldVal( 'uas_schema_aggregaterating_item_reviewed' );
        if ( item ) { node.itemReviewed = { '@type': 'Thing', name: item }; }
        var rating = fieldVal( 'uas_schema_aggregaterating_rating_value' );
        if ( rating ) { node.ratingValue = parseFloat( rating ) || rating; }
        var best = fieldVal( 'uas_schema_aggregaterating_best_rating' );
        if ( best ) { node.bestRating = parseFloat( best ) || best; }
        var worst = fieldVal( 'uas_schema_aggregaterating_worst_rating' );
        if ( worst ) { node.worstRating = parseFloat( worst ) || worst; }
        var count = fieldVal( 'uas_schema_aggregaterating_rating_count' );
        if ( count ) { node.ratingCount = parseInt( count, 10 ) || count; }
        return node;
    }

    function buildItemListPreview() {
        var node = { '@type': 'ItemList', itemListElement: [] };
        var pos = 1;
        $( '#uas-itemlist-repeater .uas-itemlist-row' ).each( function () {
            var name  = $( this ).find( 'input:eq(0)' ).val();
            var url   = $( this ).find( 'input:eq(1)' ).val();
            var image = $( this ).find( 'input:eq(2)' ).val();
            if ( name ) {
                var listItem = { '@type': 'ListItem', position: pos, name: name };
                if ( url ) { listItem.url = url; }
                if ( image ) { listItem.image = image; }
                node.itemListElement.push( listItem );
                pos++;
            }
        } );
        return node;
    }

    function buildLocalBusinessPreview() {
        var node = {
            '@type': 'LocalBusiness',
            'name' : fieldVal( 'uas_schema_localbusiness_name' ),
        };
        var logo = fieldVal( 'uas_schema_localbusiness_logo' );
        if ( logo ) { node.logo = logo; }
        var phone = fieldVal( 'uas_schema_localbusiness_phone' );
        if ( phone ) { node.telephone = phone; }
        var website = fieldVal( 'uas_schema_localbusiness_website' );
        if ( website ) { node.url = website; }
        var addr = fieldVal( 'uas_schema_localbusiness_address' );
        var city = fieldVal( 'uas_schema_localbusiness_city' );
        var region = fieldVal( 'uas_schema_localbusiness_region' );
        var postal = fieldVal( 'uas_schema_localbusiness_postal_code' );
        var country = fieldVal( 'uas_schema_localbusiness_country' );
        if ( addr || city || region || postal || country ) {
            node.address = {
                '@type'          : 'PostalAddress',
                streetAddress    : addr,
                addressLocality  : city,
                addressRegion    : region,
                postalCode       : postal,
                addressCountry   : country,
            };
        }
        return node;
    }

    function buildWebPagePreview() {
        var node = {
            '@type': 'WebPage',
            'name' : fieldVal( 'uas_schema_webpage_name' ),
        };
        var desc = fieldVal( 'uas_schema_webpage_description' );
        if ( desc ) { node.description = desc; }
        var url = fieldVal( 'uas_schema_webpage_url' );
        if ( url ) { node.url = url; }
        return node;
    }

    // =========================================================================
    // Bind live preview updates to all schema fields
    // =========================================================================

    $( document ).on( 'input change', '.uas-schema-field, .uas-schema-type-checkbox, input[name="uas_schema_enabled"]', function () {
        refreshPreview();
    } );

    // =========================================================================
    // Initialise on document ready
    // =========================================================================

    $( function () {
        // Initial preview render.
        refreshPreview();
    } );

}( jQuery ) );
