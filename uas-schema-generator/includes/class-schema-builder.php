<?php
/**
 * Schema Builder – builds individual schema arrays and combines them into @graph.
 *
 * @package UAS_Schema_Generator
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class UAS_Schema_Builder
 */
class UAS_Schema_Builder {

    /**
     * Build a Product schema array.
     *
     * @param array $data Post meta data for this schema type.
     * @return array
     */
    public function build_product( array $data ) {
        $schema = array(
            '@type'       => 'Product',
            'name'        => uas_schema_sanitize_text( $data['name'] ?? '' ),
            'description' => uas_schema_sanitize_text( $data['description'] ?? '' ),
        );

        if ( ! empty( $data['brand'] ) ) {
            $schema['brand'] = array(
                '@type' => 'Brand',
                'name'  => uas_schema_sanitize_text( $data['brand'] ),
            );
        }

        if ( ! empty( $data['sku'] ) ) {
            $schema['sku'] = uas_schema_sanitize_text( $data['sku'] );
        }

        if ( ! empty( $data['image'] ) ) {
            $schema['image'] = uas_schema_sanitize_url( $data['image'] );
        }

        // Offer block.
        if ( ! empty( $data['price'] ) || ! empty( $data['currency'] ) || ! empty( $data['availability'] ) ) {
            $offer = array( '@type' => 'Offer' );
            if ( ! empty( $data['price'] ) ) {
                $offer['price'] = uas_schema_sanitize_float( $data['price'] );
            }
            $offer['priceCurrency'] = ! empty( $data['currency'] ) ? uas_schema_sanitize_text( $data['currency'] ) : 'USD';
            if ( ! empty( $data['availability'] ) ) {
                $offer['availability'] = 'https://schema.org/' . uas_schema_sanitize_text( $data['availability'] );
            }
            $schema['offers'] = $offer;
        }

        // Aggregate rating block.
        if ( ! empty( $data['rating_value'] ) ) {
            $schema['aggregateRating'] = array(
                '@type'       => 'AggregateRating',
                'ratingValue' => uas_schema_sanitize_rating( $data['rating_value'] ),
                'reviewCount' => uas_schema_sanitize_int( $data['review_count'] ?? 1 ),
            );
        }

        // AdditionalProperty repeater.
        if ( ! empty( $data['additional_properties'] ) && is_array( $data['additional_properties'] ) ) {
            $props = array();
            foreach ( $data['additional_properties'] as $prop ) {
                $name  = uas_schema_sanitize_text( $prop['name'] ?? '' );
                $value = uas_schema_sanitize_text( $prop['value'] ?? '' );
                if ( $name !== '' ) {
                    $props[] = array(
                        '@type'     => 'PropertyValue',
                        'name'      => $name,
                        'value'     => $value,
                    );
                }
            }
            if ( ! empty( $props ) ) {
                $schema['additionalProperty'] = $props;
            }
        }

        return apply_filters( 'uas_schema_product', $schema, $data );
    }

    /**
     * Build a FAQPage schema array.
     *
     * @param array $data Post meta data.
     * @return array
     */
    public function build_faq( array $data ) {
        $schema = array(
            '@type'      => 'FAQPage',
            'mainEntity' => array(),
        );

        if ( ! empty( $data['faqs'] ) && is_array( $data['faqs'] ) ) {
            foreach ( $data['faqs'] as $faq ) {
                $question = uas_schema_sanitize_text( $faq['question'] ?? '' );
                $answer   = uas_schema_sanitize_text( $faq['answer'] ?? '' );
                if ( $question !== '' ) {
                    $schema['mainEntity'][] = array(
                        '@type'          => 'Question',
                        'name'           => $question,
                        'acceptedAnswer' => array(
                            '@type' => 'Answer',
                            'text'  => $answer,
                        ),
                    );
                }
            }
        }

        return apply_filters( 'uas_schema_faq', $schema, $data );
    }

    /**
     * Build an Article schema array.
     *
     * @param array $data Post meta data.
     * @return array
     */
    public function build_article( array $data ) {
        $schema = array(
            '@type'    => 'Article',
            'headline' => uas_schema_sanitize_text( $data['headline'] ?? '' ),
        );

        if ( ! empty( $data['author'] ) ) {
            $schema['author'] = array(
                '@type' => 'Person',
                'name'  => uas_schema_sanitize_text( $data['author'] ),
            );
        }

        if ( ! empty( $data['publisher_name'] ) ) {
            $publisher = array(
                '@type' => 'Organization',
                'name'  => uas_schema_sanitize_text( $data['publisher_name'] ),
            );
            if ( ! empty( $data['publisher_logo'] ) ) {
                $publisher['logo'] = array(
                    '@type' => 'ImageObject',
                    'url'   => uas_schema_sanitize_url( $data['publisher_logo'] ),
                );
            }
            $schema['publisher'] = $publisher;
        }

        if ( ! empty( $data['date_published'] ) ) {
            $schema['datePublished'] = uas_schema_sanitize_text( $data['date_published'] );
        }
        if ( ! empty( $data['date_modified'] ) ) {
            $schema['dateModified'] = uas_schema_sanitize_text( $data['date_modified'] );
        }
        if ( ! empty( $data['image'] ) ) {
            $schema['image'] = uas_schema_sanitize_url( $data['image'] );
        }
        if ( ! empty( $data['description'] ) ) {
            $schema['description'] = uas_schema_sanitize_text( $data['description'] );
        }

        return apply_filters( 'uas_schema_article', $schema, $data );
    }

    /**
     * Build a Review schema array.
     *
     * @param array $data Post meta data.
     * @return array
     */
    public function build_review( array $data ) {
        $schema = array(
            '@type' => 'Review',
        );

        if ( ! empty( $data['reviewer_name'] ) ) {
            $schema['author'] = array(
                '@type' => 'Person',
                'name'  => uas_schema_sanitize_text( $data['reviewer_name'] ),
            );
        }

        if ( ! empty( $data['rating_value'] ) ) {
            $schema['reviewRating'] = array(
                '@type'       => 'Rating',
                'ratingValue' => uas_schema_sanitize_rating( $data['rating_value'] ),
            );
        }

        if ( ! empty( $data['review_body'] ) ) {
            $schema['reviewBody'] = uas_schema_sanitize_rich_text( $data['review_body'] );
        }

        if ( ! empty( $data['date_published'] ) ) {
            $schema['datePublished'] = uas_schema_sanitize_text( $data['date_published'] );
        }

        return apply_filters( 'uas_schema_review', $schema, $data );
    }

    /**
     * Build an AggregateRating schema array.
     *
     * @param array $data Post meta data.
     * @return array
     */
    public function build_aggregate_rating( array $data ) {
        $schema = array(
            '@type'       => 'AggregateRating',
            'itemReviewed' => array(
                '@type' => 'Thing',
                'name'  => uas_schema_sanitize_text( $data['item_reviewed'] ?? '' ),
            ),
            'ratingValue' => uas_schema_sanitize_rating( $data['rating_value'] ?? 5 ),
            'bestRating'  => uas_schema_sanitize_float( $data['best_rating'] ?? 5 ),
            'worstRating' => uas_schema_sanitize_float( $data['worst_rating'] ?? 1 ),
            'ratingCount' => uas_schema_sanitize_int( $data['rating_count'] ?? 1 ),
        );

        return apply_filters( 'uas_schema_aggregate_rating', $schema, $data );
    }

    /**
     * Build an ItemList (Comparison) schema array.
     *
     * @param array $data Post meta data.
     * @return array
     */
    public function build_itemlist( array $data ) {
        $schema = array(
            '@type'           => 'ItemList',
            'itemListElement' => array(),
        );

        if ( ! empty( $data['items'] ) && is_array( $data['items'] ) ) {
            $position = 1;
            foreach ( $data['items'] as $item ) {
                $name = uas_schema_sanitize_text( $item['name'] ?? '' );
                $url  = uas_schema_sanitize_url( $item['url'] ?? '' );
                if ( $name !== '' ) {
                    $list_item = array(
                        '@type'    => 'ListItem',
                        'position' => $position,
                        'name'     => $name,
                    );
                    if ( $url ) {
                        $list_item['url'] = $url;
                    }
                    if ( ! empty( $item['image'] ) ) {
                        $list_item['image'] = uas_schema_sanitize_url( $item['image'] );
                    }
                    $schema['itemListElement'][] = $list_item;
                    $position++;
                }
            }
        }

        return apply_filters( 'uas_schema_itemlist', $schema, $data );
    }

    /**
     * Build a LocalBusiness schema array.
     *
     * @param array $data Post meta data.
     * @return array
     */
    public function build_local_business( array $data ) {
        $schema = array(
            '@type' => 'LocalBusiness',
            'name'  => uas_schema_sanitize_text( $data['name'] ?? '' ),
        );

        if ( ! empty( $data['logo'] ) ) {
            $schema['logo'] = uas_schema_sanitize_url( $data['logo'] );
        }
        if ( ! empty( $data['phone'] ) ) {
            $schema['telephone'] = uas_schema_sanitize_text( $data['phone'] );
        }
        if ( ! empty( $data['website'] ) ) {
            $schema['url'] = uas_schema_sanitize_url( $data['website'] );
        }

        // Address block.
        $has_address = ! empty( $data['address'] ) || ! empty( $data['city'] ) || ! empty( $data['region'] )
                       || ! empty( $data['postal_code'] ) || ! empty( $data['country'] );
        if ( $has_address ) {
            $schema['address'] = array(
                '@type'           => 'PostalAddress',
                'streetAddress'   => uas_schema_sanitize_text( $data['address'] ?? '' ),
                'addressLocality' => uas_schema_sanitize_text( $data['city'] ?? '' ),
                'addressRegion'   => uas_schema_sanitize_text( $data['region'] ?? '' ),
                'postalCode'      => uas_schema_sanitize_text( $data['postal_code'] ?? '' ),
                'addressCountry'  => uas_schema_sanitize_text( $data['country'] ?? '' ),
            );
        }

        return apply_filters( 'uas_schema_local_business', $schema, $data );
    }

    /**
     * Build a WebPage schema array.
     *
     * @param array $data Post meta data.
     * @return array
     */
    public function build_webpage( array $data ) {
        $schema = array(
            '@type' => 'WebPage',
            'name'  => uas_schema_sanitize_text( $data['name'] ?? '' ),
        );

        if ( ! empty( $data['description'] ) ) {
            $schema['description'] = uas_schema_sanitize_text( $data['description'] );
        }
        if ( ! empty( $data['url'] ) ) {
            $schema['url'] = uas_schema_sanitize_url( $data['url'] );
        }

        return apply_filters( 'uas_schema_webpage', $schema, $data );
    }

    /**
     * Combine one or more schema nodes into a JSON-LD document with @graph.
     *
     * @param array $nodes Array of schema arrays.
     * @return array
     */
    public function combine( array $nodes ) {
        $document = array(
            '@context' => 'https://schema.org',
            '@graph'   => $nodes,
        );
        return apply_filters( 'uas_schema_combined', $document, $nodes );
    }
}
