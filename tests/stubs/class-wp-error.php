<?php
/**
 * Minimal stand-in for WP_Error (only the methods the plugin uses).
 *
 * @package BG_Invoice_Fields
 */

if ( ! class_exists( 'WP_Error' ) ) {
	/**
	 * Minimal stand-in for WP_Error with the methods the plugin uses.
	 */
	class WP_Error {

		/**
		 * Messages keyed by code.
		 *
		 * @var array<string, string[]>
		 */
		private $messages = array();

		/**
		 * Data keyed by code.
		 *
		 * @var array<string, mixed>
		 */
		private $data = array();

		/**
		 * Adds an error.
		 *
		 * @param string $code    Code.
		 * @param string $message Message.
		 * @param mixed  $data    Data.
		 * @return void
		 */
		public function add( $code, $message, $data = '' ) {
			$this->messages[ $code ][] = $message;
			if ( '' !== $data ) {
				$this->data[ $code ] = $data;
			}
		}

		/**
		 * Whether there are errors.
		 *
		 * @return bool
		 */
		public function has_errors() {
			return ! empty( $this->messages );
		}

		/**
		 * Error codes.
		 *
		 * @return string[]
		 */
		public function get_error_codes() {
			return array_keys( $this->messages );
		}

		/**
		 * First message of a code.
		 *
		 * @param string $code Code.
		 * @return string
		 */
		public function get_error_message( $code ) {
			return $this->messages[ $code ][0] ?? '';
		}

		/**
		 * Data of a code.
		 *
		 * @param string $code Code.
		 * @return mixed
		 */
		public function get_error_data( $code ) {
			return $this->data[ $code ] ?? null;
		}
	}
}
