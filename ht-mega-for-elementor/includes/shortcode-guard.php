<?php
/**
 * Guard for rendered output that WordPress or Elementor parses for shortcodes again.
 *
 * Loaded directly from the main plugin file because Gutenberg block renderers use it too.
 */
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

if ( ! function_exists( 'htmega_neutralize_shortcodes' ) ) {

    /**
     * Stop already-rendered HTML from being executed as shortcodes.
     *
     * Widget and block output goes through do_shortcode() again (Elementor, then
     * the_content), so square brackets that came from visitors or users must not
     * survive. Brackets are written as hexadecimal character references, which the
     * browser displays and submits as "[" and "]". The decimal forms &#91; / &#93;
     * are replaced too, because do_shortcode() turns them back into brackets.
     *
     * Contents of <script> and <style> are left untouched: browsers do not decode
     * character references there, so changing them would break form scripts. Any
     * visitor-controlled value printed inside them must therefore be encoded where
     * it is printed (%5B / %5D in URLs, \u005B / \u005D in JavaScript strings).
     *
     * Only pass HTML whose shortcodes have already been expanded.
     *
     * @param string $html Rendered HTML or escaped text.
     * @return string
     */
    function htmega_neutralize_shortcodes( $html ) {
        $html   = (string) $html;
        $search = array( '[', ']', '&#91;', '&#93;' );
        $hex    = array( '&#x5B;', '&#x5D;', '&#x5B;', '&#x5D;' );

        $result   = '';
        $copied   = 0;       // Length of the input already added to the result.
        $offset   = 0;       // Where to look for the next opening tag.
        $unclosed = array(); // Tag names with no closing tag further on.

        // The opening and closing tags are searched for separately. A single pattern
        // spanning the whole element hits PCRE's backtracking limit on large scripts.
        while ( preg_match( '#<(script|style)(?=[\s/>])#i', $html, $open, PREG_OFFSET_CAPTURE, $offset ) ) {
            $start = $open[0][1];
            $tag   = strtolower( $open[1][0] );

            if ( isset( $unclosed[ $tag ] ) || ! preg_match( '#</' . $tag . '\s*>#i', $html, $close, PREG_OFFSET_CAPTURE, $start ) ) {
                // Never closed, so it is handled like any other markup.
                $unclosed[ $tag ] = true;
                $offset           = $start + 1;
                continue;
            }

            $end     = $close[0][1] + strlen( $close[0][0] );
            $result .= str_replace( $search, $hex, substr( $html, $copied, $start - $copied ) );
            $result .= substr( $html, $start, $end - $start );
            $copied  = $end;
            $offset  = $end;
        }

        return $result . str_replace( $search, $hex, substr( $html, $copied ) );
    }
}
