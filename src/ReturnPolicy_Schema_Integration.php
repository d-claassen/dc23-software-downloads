<?php

namespace DC23\SoftwareDownloads;

final class ReturnPolicy_Schema_Integration {

    public function register(): void {
        \add_filter( 'wpseo_schema_organization', [ $this, 'extend_organization_with_return_policy' ], 10, 2 );
        \add_filter( 'wpseo_schema_graph_pieces', [ $this, 'add_product_return_policy' ], 10, 2 );
        
        \add_filter( 'edd_generate_download_structured_data_offer', [ $this, 'extend_offer_with_return_policy' ], 10, 2 );
        \add_filter( 'edd_generate_download_structured_data_variable_price_offer', [ $this, 'extend_offer_with_return_policy' ], 10, 2 );
	
    }
    
    public function extend_organization_with_return_policy( $organization_piece, $context ) {
        $country = \edd_get_option( 'base_country', '' );
        if ( $country === '' ) {
            // Country is required. Bail out.
            return $organization_piece;
        }
        
        $return_policy = [
            '@type' => 'MerchantReturnPolicy',
            'applicableCountry' => $country,
        ];
        
        $refundability = edd_get_option( 'refundability', 'refundable' );
        if ( $refundability === 'nonrefundable' ) {
            $return_policy['returnPolicyCategory'] = 'https://schema.org/MerchantReturnNotPermitted';
        } else {
            $return_window = edd_get_option( 'refund_window', 0 ); // needs to be 0 here
            if ( empty( $return_window ) ) {
                $return_policy['returnPolicyCategory'] = 'https://schema.org/MerchantReturnUnlimitedWindow';
            } else {                
                $return_policy['returnPolicyCategory'] = 'https://schema.org/MerchantReturnFiniteReturnWindow';
                $return_policy['merchantReturnDays'] = absint( $return_window );
            }
        }
    
        $organization_piece['hasMerchantReturnPolicy'] = $return_policy;
        
        return $organization_piece;
    }
    
    /**
     * Adds a return policy graph piece to the schema collector.
     *
     * @param list<\Yoast\WP\SEO\Generators\Schema\Abstract_Schema_Piece> $pieces  The current graph pieces.
     * @param \Yoast\WP\SEO\Context\Meta_Tags_Context                       $context The current context.
     *
     * @return list<\Yoast\WP\SEO\Generators\Schema\Abstract_Schema_Piece> The graph pieces.
     */
    public function add_product_return_policy( $pieces, $context ) {
       $pieces[] = new Generators\Schema\ReturnPolicy();
    
       return $pieces;
    }
    
	/**
	 * Filter the structured data for a single price offer.
     *
     * @param array         $offer_piece Structured data for a single price offer.
     * @param \EDD_Download $download    Download object.
     */
    public function extend_offer_with_return_policy( $offer_piece, $download ) {
        $context = \YoastSEO()->meta->for_current_page();
                
        if ( ! $this->has_custom_refunds( $download, $context ) ) {
            return $offer_piece;
        }

        $returnPolicyId = $context->canonical . '#/schema/return-policy/' . $download->ID;
        $offer_piece['hasMerchantReturnPolicy'] = [
            '@id' => $returnPolicyId,
        ];
        
        return $offer_piece;
    }
    	
    /**
	 * Filter the structured data for a variably price offer.
     *
     * @param array         $offer_pieces Structured data for the variable price offers.
     * @param \EDD_Download $download     Download object.
     */
    public function extend_variable_offer_with_return_policy( $offer_pieces, $download ) {
        $context = \YoastSEO()->meta->for_current_page();
                
        if ( ! $this->has_custom_refunds( $download, $context ) ) {
            return $offer_pieces;
        }

        $returnPolicyId = $context->canonical . '#/schema/return-policy/' . $download->ID;
        foreach( $offer_pieces as $key => $offer_piece ) {
            $offer_pieces[$key]['hasMerchantReturnPolicy'] = [
                '@id' => $returnPolicyId,
            ];
        }

        return $offer_pieces;
    }

    private function has_custom_refunds( \EDD_Download $download, $context ): bool {
        if ( $download->refundability === '' ) {
            if ( WP_DEBUG === true ) {
                \error_log(
                    \sprintf('<!-- %s (%s::%s) -->%s',
                        '\EDD_Download model cache bug workaround.',
                        __CLASS__,
                        __FUNCTION__,
                        PHP_EOL,
                    )
                );
            }
           $download->refundability = null;
        }
        
        $global_refundability   = \edd_get_option('refundability', 'refundable');
        $download_refundability = $download->get_refundability();

        // Custom refundable setting?
        if ( $download_refundability !== '' && $global_refundability !== $download_refundability ) {
            return true;
        }

        $global_refund_window   = \edd_get_option('refund_window');
        $download_refund_window = $download->get_refund_window();

        // Custom refund_window setting?
        if ( $download_refund_window !== '' && $global_refund_window !== $download_refund_window ) {
            return true;
        }
        
        // No custom settings.
        return false;
    }
}
