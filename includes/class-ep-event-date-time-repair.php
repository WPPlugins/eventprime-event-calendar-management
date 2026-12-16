<?php
/**
 * Batched, idempotent repair of events that lack em_start_date_time / em_end_date_time (#2398).
 *
 * @package Eventprime_Event_Calendar_Management
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fills the missing date-time meta of existing events in small cron batches. Existing values are never overwritten.
 */
class EP_Event_Date_Time_Repair {

	const OPTION = 'ep_event_date_time_repair';
	const HOOK   = 'ep_repair_event_date_time_batch';
	const LOCK   = 'ep_event_date_time_repair_lock';
	const BATCH  = 200;
	const BUDGET = 10;
	const DELAY  = 30;

	/**
	 * Default state.
	 *
	 * @return array
	 */
	private function default_state() {
		return array(
			'version'     => 1,
			'status'      => 'pending',
			'last_id'     => 0,
			'repaired'    => 0,
			'skipped'     => 0,
			'skipped_ids' => array(),
			'started'     => time(),
			'finished'    => 0,
			'last_run'    => 0,
		);
	}

	/**
	 * Create the state on first run and keep one batch scheduled until done. One option read per request.
	 */
	public function maybe_start() {
		$state = get_option( self::OPTION );
		if ( false !== $state ) {
			if ( is_array( $state ) && isset( $state['status'] ) && 'done' !== $state['status'] && ! wp_next_scheduled( self::HOOK ) ) {
				wp_schedule_single_event( time() + self::DELAY, self::HOOK );
			}
			return;
		}
		add_option( self::OPTION, $this->default_state(), '', 'yes' );
		wp_schedule_single_event( time() + self::DELAY, self::HOOK );
	}

	/**
	 * Keeps sites with WP-Cron disabled moving: one batch from wp-admin at most every five minutes.
	 */
	public function maybe_run_from_admin() {
		$state = get_option( self::OPTION );
		if ( ! is_array( $state ) || ! isset( $state['status'] ) || 'done' === $state['status'] ) {
			return;
		}
		if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! empty( $state['last_run'] ) && ( time() - (int) $state['last_run'] ) < 300 ) {
			return;
		}
		$this->run_batch();
	}

	/**
	 * Process one batch.
	 *
	 * @param int $limit  Maximum events fetched.
	 * @param int $budget Seconds before the batch stops.
	 * @return array|null State, or null when another batch holds the lock.
	 */
	public function run_batch( $limit = self::BATCH, $budget = self::BUDGET ) {
		global $wpdb;
		if ( get_transient( self::LOCK ) ) {
			return null;
		}
		set_transient( self::LOCK, 1, 120 );
		$state = get_option( self::OPTION );
		if ( ! is_array( $state ) ) {
			$state = $this->default_state();
		}
		try {
			$limit = max( 1, (int) $limit );
			$t0    = microtime( true );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- batched repair scan of missing meta.
			$ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT p.ID FROM {$wpdb->posts} p
					WHERE p.post_type = 'em_event' AND p.post_status NOT IN ('trash','auto-draft') AND p.ID > %d
					AND ( NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id = p.ID AND m.meta_key = 'em_start_date_time' AND m.meta_value <> '' )
					OR NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} m2 WHERE m2.post_id = p.ID AND m2.meta_key = 'em_end_date_time' AND m2.meta_value <> '' ) )
					ORDER BY p.ID ASC LIMIT %d",
					(int) $state['last_id'],
					$limit
				)
			);
			$ids = array_map( 'intval', (array) $ids );
			if ( ! empty( $ids ) ) {
				update_meta_cache( 'post', $ids );
			}
			$functions = new Eventprime_Basic_Functions();
			$consumed  = true;
			foreach ( $ids as $id ) {
				if ( ( microtime( true ) - $t0 ) > $budget ) {
					$consumed = false;
					break;
				}
				$result = $functions->ep_sync_event_date_time_meta( $id, false );
				if ( false === $result ) {
					++$state['skipped'];
					if ( count( $state['skipped_ids'] ) < 20 ) {
						$state['skipped_ids'][] = $id;
					}
				} elseif ( ! empty( $result['start'] ) || ! empty( $result['end'] ) ) {
					++$state['repaired'];
				}
				$state['last_id'] = $id;
			}
			$state['last_run'] = time();
			if ( $consumed && count( $ids ) < $limit ) {
				$state['status']   = 'done';
				$state['finished'] = time();
				wp_clear_scheduled_hook( self::HOOK );
			} else {
				$state['status'] = 'running';
				if ( ! wp_next_scheduled( self::HOOK ) ) {
					wp_schedule_single_event( time() + self::DELAY, self::HOOK );
				}
			}
			update_option( self::OPTION, $state, 'yes' );
			if ( 'done' === $state['status'] ) {
				do_action( 'ep_event_date_time_repair_complete', $state ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- ep_ is the established hook prefix.
			}
		} finally {
			delete_transient( self::LOCK );
		}
		return $state;
	}
}
