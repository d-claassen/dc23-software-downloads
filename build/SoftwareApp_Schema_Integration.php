<?php

namespace DC23\SoftwareDownloads;

final class SoftwareApp_Schema_Integration {
    public function register(): void {
        \add_filter( 'wpseo_schema_graph_pieces', [ $this, 'add_software_app' ], 10, 2 );
   }
    /**
     * Adds a software app graph piece to the schema collector.
     *
     * @param list<\Yoast\WP\SEO\Generators\Schema\Abstract_Schema_Piece> $pieces  The current graph pieces.
     * @param \Yoast\WP\SEO\Context\Meta_Tags_Context                       $context The current context.
     *
     * @return list<\Yoast\WP\SEO\Generators\Schema\Abstract_Schema_Piece> The graph pieces.
     */
    public function add_software_app( $pieces, $context ) {
       $pieces[] = new Generators\Schema\SoftwareApp();
    
       return $pieces;
    }
    
}
    