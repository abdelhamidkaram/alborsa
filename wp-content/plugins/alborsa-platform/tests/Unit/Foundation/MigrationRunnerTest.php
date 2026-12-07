<?php
/**
 * Foundation migration tests.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Foundation;

use Alborsa\Platform\Foundation\MigrationRunner;
use Alborsa\Platform\Foundation\RoleCapabilities;
use Alborsa\Platform\Tests\Support\WpdbDouble;
use Alborsa\Platform\Tests\UnitTestCase;
use Brain\Monkey\Functions;

final class MigrationRunnerTest extends UnitTestCase {
	public function test_schema_sql_contains_expected_columns_keys_and_formatting(): void {
		$table_name      = 'wp_alb_relationships';
		$charset_collate = 'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';
		$sql             = MigrationRunner::relationships_table_schema( $table_name, $charset_collate );

		self::assertStringContainsString( 'CREATE TABLE wp_alb_relationships', $sql );
		self::assertStringContainsString( 'id bigint(20) unsigned NOT NULL auto_increment', $sql );
		self::assertStringContainsString( 'from_object_id bigint(20) unsigned NOT NULL', $sql );
		self::assertStringContainsString( 'from_object_type varchar(32) NOT NULL', $sql );
		self::assertStringContainsString( 'to_object_id bigint(20) unsigned NOT NULL', $sql );
		self::assertStringContainsString( 'to_object_type varchar(32) NOT NULL', $sql );
		self::assertStringContainsString( 'relation_type varchar(32) NOT NULL', $sql );
		self::assertStringContainsString( 'sort_order int(11) NOT NULL default 0', $sql );
		self::assertStringContainsString( 'created_at datetime NOT NULL', $sql );
		self::assertStringContainsString( 'PRIMARY KEY  (id)', $sql );
		self::assertStringContainsString( 'UNIQUE KEY uq_relationship (from_object_id, from_object_type, to_object_id, to_object_type, relation_type)', $sql );
		self::assertStringContainsString( 'KEY ix_target_lookup (to_object_id, to_object_type, relation_type)', $sql );
		self::assertStringContainsString( $charset_collate, $sql );
		self::assertStringNotContainsString( 'FOREIGN KEY', $sql );
	}

	public function test_market_quote_schema_contains_snapshot_columns_and_unique_key(): void {
		$sql = MigrationRunner::market_quotes_table_schema(
			'wp_alb_market_quotes',
			'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
		);

		self::assertStringContainsString( 'CREATE TABLE wp_alb_market_quotes', $sql );
		self::assertStringContainsString( 'asset_id bigint(20) unsigned NOT NULL', $sql );
		self::assertStringContainsString( 'provider_key varchar(32) NOT NULL', $sql );
		self::assertStringContainsString( 'price decimal(30,10) NULL', $sql );
		self::assertStringContainsString( 'market_timestamp datetime NOT NULL', $sql );
		self::assertStringContainsString( 'delay_seconds int(10) unsigned NOT NULL default 0', $sql );
		self::assertStringContainsString( 'UNIQUE KEY uq_asset_provider (asset_id, provider_key)', $sql );
		self::assertStringContainsString( 'KEY ix_status_received (status, received_at)', $sql );
		self::assertStringNotContainsString( 'FOREIGN KEY', $sql );
	}

	public function test_contact_messages_schema_contains_expected_columns_and_keys(): void {
		$sql = MigrationRunner::contact_messages_table_schema(
			'wp_alb_contact_messages',
			'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
		);

		self::assertStringContainsString( 'CREATE TABLE wp_alb_contact_messages', $sql );
		self::assertStringContainsString( 'reference_code varchar(24) NOT NULL', $sql );
		self::assertStringContainsString( 'topic varchar(32) NOT NULL', $sql );
		self::assertStringContainsString( 'sender_email varchar(190) NOT NULL', $sql );
		self::assertStringContainsString( 'reply_due_at datetime NOT NULL', $sql );
		self::assertStringContainsString( 'UNIQUE KEY uq_reference_code (reference_code)', $sql );
		self::assertStringContainsString( 'KEY ix_status_created (status, created_at)', $sql );
		self::assertStringNotContainsString( 'FOREIGN KEY', $sql );
	}

	public function test_education_progress_schema_contains_expected_columns_and_keys(): void {
		$sql = MigrationRunner::education_progress_table_schema(
			'wp_alb_education_progress',
			'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
		);

		self::assertStringContainsString( 'CREATE TABLE wp_alb_education_progress', $sql );
		self::assertStringContainsString( 'user_id bigint(20) unsigned NOT NULL', $sql );
		self::assertStringContainsString( 'lesson_id bigint(20) unsigned NOT NULL', $sql );
		self::assertStringContainsString( 'is_completed tinyint(1) unsigned NOT NULL default 0', $sql );
		self::assertStringContainsString( 'is_saved tinyint(1) unsigned NOT NULL default 0', $sql );
		self::assertStringContainsString( 'UNIQUE KEY uq_user_lesson (user_id, lesson_id)', $sql );
		self::assertStringContainsString( 'KEY ix_user_completed (user_id, is_completed)', $sql );
		self::assertStringNotContainsString( 'FOREIGN KEY', $sql );
	}

	public function test_repeat_run_stores_both_migrations_once_and_is_idempotent(): void {
		$options        = array();
		$version_writes = 0;
		$this->mock_options( $options, $version_writes );

		Functions\when( 'dbDelta' )->justReturn( array() );

		$this->set_wpdb_for_test(
			$this->create_stub_wpdb(
				array( 'wp_alb_relationships', 'wp_alb_market_quotes', 'wp_alb_contact_messages', 'wp_alb_education_progress' )
			)
		);
		$runner = new MigrationRunner( new RoleCapabilities( array() ) );

		self::assertNull( $runner->run() );
		self::assertNull( $runner->run() );
		self::assertSame( MigrationRunner::LATEST_VERSION, $options[ MigrationRunner::VERSION_OPTION ] );
		self::assertSame( 7, $version_writes );
		self::assertArrayNotHasKey( MigrationRunner::LOCK_OPTION, $options );
	}

	public function test_run_from_v1_advances_to_latest_version(): void {
		$options        = array( MigrationRunner::VERSION_OPTION => 1 );
		$version_writes = 0;
		$this->mock_options( $options, $version_writes );

		$executed_sql = array();
		Functions\when( 'dbDelta' )->alias(
			static function ( string $sql ) use ( &$executed_sql ): array {
				$executed_sql[] = $sql;
				return array();
			}
		);

		$this->set_wpdb_for_test(
			$this->create_stub_wpdb(
				array( 'wp_alb_relationships', 'wp_alb_market_quotes', 'wp_alb_contact_messages', 'wp_alb_education_progress' )
			)
		);
		$runner = new MigrationRunner( new RoleCapabilities( array() ) );

		self::assertNull( $runner->run() );
		self::assertCount( 4, $executed_sql );
		self::assertStringContainsString( 'CREATE TABLE wp_alb_relationships', $executed_sql[0] );
		self::assertStringContainsString( 'CREATE TABLE wp_alb_market_quotes', $executed_sql[1] );
		self::assertStringContainsString( 'CREATE TABLE wp_alb_contact_messages', $executed_sql[2] );
		self::assertStringContainsString( 'CREATE TABLE wp_alb_education_progress', $executed_sql[3] );
		self::assertSame( MigrationRunner::LATEST_VERSION, $options[ MigrationRunner::VERSION_OPTION ] );
		self::assertSame( 6, $version_writes );
	}

	public function test_run_from_v2_installs_updated_role_capabilities(): void {
		$options        = array( MigrationRunner::VERSION_OPTION => 2 );
		$version_writes = 0;
		$this->mock_options( $options, $version_writes );

		$editor_role = new class() {
			/** @var list<string> */
			public array $capabilities = array();

			public function add_cap( string $capability ): void {
				$this->capabilities[] = $capability;
			}
		};

		Functions\when( 'get_role' )->justReturn( $editor_role );
		Functions\when( 'dbDelta' )->justReturn( array() );
		$this->set_wpdb_for_test(
			$this->create_stub_wpdb( array( 'wp_alb_market_quotes', 'wp_alb_contact_messages', 'wp_alb_education_progress' ) )
		);
		$runner = new MigrationRunner(
			new RoleCapabilities(
				array( 'editor' => array( RoleCapabilities::EDIT_CONTENT ) )
			)
		);

		self::assertNull( $runner->run() );
		self::assertContains( RoleCapabilities::EDIT_CONTENT, $editor_role->capabilities );
		self::assertSame( MigrationRunner::LATEST_VERSION, $options[ MigrationRunner::VERSION_OPTION ] );
		self::assertSame( 5, $version_writes );
	}

	public function test_run_from_v3_creates_market_quotes_table(): void {
		$options        = array( MigrationRunner::VERSION_OPTION => 3 );
		$version_writes = 0;
		$this->mock_options( $options, $version_writes );

		$executed_sql = array();
		Functions\when( 'dbDelta' )->alias(
			static function ( string $sql ) use ( &$executed_sql ): array {
				$executed_sql[] = $sql;
				return array();
			}
		);
		$this->set_wpdb_for_test(
			$this->create_stub_wpdb( array( 'wp_alb_market_quotes', 'wp_alb_contact_messages', 'wp_alb_education_progress' ) )
		);

		$migration_error = ( new MigrationRunner( new RoleCapabilities( array() ) ) )->run();

		self::assertNull( $migration_error );
		self::assertStringContainsString( 'CREATE TABLE wp_alb_market_quotes', $executed_sql[0] );
		self::assertStringContainsString( 'CREATE TABLE wp_alb_contact_messages', $executed_sql[1] );
		self::assertStringContainsString( 'CREATE TABLE wp_alb_education_progress', $executed_sql[2] );
		self::assertSame( 7, $options[ MigrationRunner::VERSION_OPTION ] );
		self::assertSame( 4, $version_writes );
	}

	public function test_run_from_v4_installs_alb_content_capabilities(): void {
		$options        = array( MigrationRunner::VERSION_OPTION => 4 );
		$version_writes = 0;
		$this->mock_options( $options, $version_writes );

		$admin_role = new class() {
			/** @var list<string> */
			public array $capabilities = array();

			public function add_cap( string $capability ): void {
				$this->capabilities[] = $capability;
			}
		};

		Functions\when( 'get_role' )->justReturn( $admin_role );
		Functions\when( 'dbDelta' )->justReturn( array() );
		$this->set_wpdb_for_test( $this->create_stub_wpdb( array( 'wp_alb_contact_messages', 'wp_alb_education_progress' ) ) );
		$runner = new MigrationRunner(
			new RoleCapabilities(
				array( 'administrator' => array( RoleCapabilities::EDIT_CONTENT ) )
			)
		);

		self::assertNull( $runner->run() );
		self::assertSame( array( 'edit_alb_contents' ), $admin_role->capabilities );
		self::assertSame( 7, $options[ MigrationRunner::VERSION_OPTION ] );
		self::assertSame( 3, $version_writes );
	}

	public function test_run_from_v5_creates_contact_messages_table(): void {
		$options        = array( MigrationRunner::VERSION_OPTION => 5 );
		$version_writes = 0;
		$this->mock_options( $options, $version_writes );

		$executed_sql = array();
		Functions\when( 'dbDelta' )->alias(
			static function ( string $sql ) use ( &$executed_sql ): array {
				$executed_sql[] = $sql;
				return array();
			}
		);
		$this->set_wpdb_for_test( $this->create_stub_wpdb( array( 'wp_alb_contact_messages', 'wp_alb_education_progress' ) ) );

		$migration_error = ( new MigrationRunner( new RoleCapabilities( array() ) ) )->run();

		self::assertNull( $migration_error );
		self::assertStringContainsString( 'CREATE TABLE wp_alb_contact_messages', $executed_sql[0] );
		self::assertStringContainsString( 'CREATE TABLE wp_alb_education_progress', $executed_sql[1] );
		self::assertSame( 7, $options[ MigrationRunner::VERSION_OPTION ] );
		self::assertSame( 2, $version_writes );
	}

	public function test_run_from_v6_creates_education_progress_table(): void {
		$options        = array( MigrationRunner::VERSION_OPTION => 6 );
		$version_writes = 0;
		$this->mock_options( $options, $version_writes );

		$executed_sql = '';
		Functions\when( 'dbDelta' )->alias(
			static function ( string $sql ) use ( &$executed_sql ): array {
				$executed_sql = $sql;
				return array();
			}
		);
		$this->set_wpdb_for_test( $this->create_stub_wpdb( 'wp_alb_education_progress' ) );

		$migration_error = ( new MigrationRunner( new RoleCapabilities( array() ) ) )->run();

		self::assertNull( $migration_error );
		self::assertStringContainsString( 'CREATE TABLE wp_alb_education_progress', $executed_sql );
		self::assertSame( 7, $options[ MigrationRunner::VERSION_OPTION ] );
		self::assertSame( 1, $version_writes );
	}

	public function test_market_quote_table_failure_does_not_advance_v3(): void {
		$options        = array( MigrationRunner::VERSION_OPTION => 3 );
		$version_writes = 0;
		$this->mock_options( $options, $version_writes );
		Functions\when( 'dbDelta' )->justReturn( array() );

		$wpdb             = $this->create_stub_wpdb( null );
		$wpdb->last_error = 'Simulated market quote table error';
		$this->set_wpdb_for_test( $wpdb );

		$migration_error = ( new MigrationRunner( new RoleCapabilities( array() ) ) )->run();

		self::assertTrue( is_wp_error( $migration_error ) );
		self::assertSame( 'alborsa_platform_table_creation_failed', $migration_error->get_error_code() );
		self::assertStringContainsString( 'wp_alb_market_quotes', $migration_error->get_error_message() );
		self::assertSame( 3, $options[ MigrationRunner::VERSION_OPTION ] );
		self::assertSame( 0, $version_writes );
	}

	public function test_table_creation_failure_returns_actionable_error_and_does_not_advance_version(): void {
		$options        = array( MigrationRunner::VERSION_OPTION => 1 );
		$version_writes = 0;
		$this->mock_options( $options, $version_writes );

		Functions\when( 'dbDelta' )->justReturn( array() );

		$wpdb             = $this->create_stub_wpdb( null );
		$wpdb->last_error = 'Table creation simulated error';
		$this->set_wpdb_for_test( $wpdb );

		$runner          = new MigrationRunner( new RoleCapabilities( array() ) );
		$migration_error = $runner->run();

		self::assertTrue( is_wp_error( $migration_error ) );
		self::assertSame( 'alborsa_platform_table_creation_failed', $migration_error->get_error_code() );
		self::assertStringContainsString( 'wp_alb_relationships', $migration_error->get_error_message() );
		self::assertStringContainsString( 'Table creation simulated error', $migration_error->get_error_message() );
		self::assertStringContainsString( 'SHOW TABLES LIKE', (string) $wpdb->last_query );
		self::assertSame( 1, $options[ MigrationRunner::VERSION_OPTION ] );
		self::assertSame( 0, $version_writes );
		self::assertArrayNotHasKey( MigrationRunner::LOCK_OPTION, $options );
	}

	public function test_run_returns_error_when_database_connection_is_unavailable(): void {
		$options        = array( MigrationRunner::VERSION_OPTION => 1 );
		$version_writes = 0;
		$this->mock_options( $options, $version_writes );

		$this->set_wpdb_for_test( null );
		$runner          = new MigrationRunner( new RoleCapabilities( array() ) );
		$migration_error = $runner->run();

		self::assertTrue( is_wp_error( $migration_error ) );
		self::assertSame( 'alborsa_platform_db_unavailable', $migration_error->get_error_code() );
		self::assertSame( 1, $options[ MigrationRunner::VERSION_OPTION ] );
		self::assertSame( 0, $version_writes );
		self::assertArrayNotHasKey( MigrationRunner::LOCK_OPTION, $options );
	}

	/**
	 * Mocks WordPress option persistence in memory for isolated migration testing.
	 *
	 * @param array<string, mixed> $options Stored options storage by reference.
	 * @param int                  $version_writes Stored version writes counter by reference.
	 */
	private function mock_options( array &$options, int &$version_writes ): void {
		Functions\when( 'get_option' )->alias(
			static function ( string $key, mixed $fallback = false ) use ( &$options ): mixed {
				return $options[ $key ] ?? $fallback;
			}
		);
		Functions\when( 'add_option' )->alias(
			static function ( string $key, mixed $value ) use ( &$options ): bool {
				if ( array_key_exists( $key, $options ) ) {
					return false;
				}

				$options[ $key ] = $value;
				return true;
			}
		);
		Functions\when( 'update_option' )->alias(
			static function ( string $key, mixed $value ) use ( &$options, &$version_writes ): bool {
				$options[ $key ] = $value;
				if ( MigrationRunner::VERSION_OPTION === $key ) {
					++$version_writes;
				}
				return true;
			}
		);
		Functions\when( 'delete_option' )->alias(
			static function ( string $key ) use ( &$options ): bool {
				unset( $options[ $key ] );
				return true;
			}
		);
	}

	/**
	 * Creates a lightweight wpdb stub for isolated schema migration testing.
	 *
	 * @param string|list<string>|null $existing_tables Simulated tables returned by SHOW TABLES LIKE.
	 * @return WpdbDouble
	 */
	private function create_stub_wpdb( string|array|null $existing_tables ): WpdbDouble {
		return new class( $existing_tables ) extends WpdbDouble {
			/** @var list<string> */
			private array $existing_tables;

			/** @param string|list<string>|null $existing_tables Simulated existing tables. */
			public function __construct( string|array|null $existing_tables ) {
				$this->prefix          = 'wp_';
				$this->existing_tables = is_array( $existing_tables )
					? array_values( $existing_tables )
					: ( null === $existing_tables ? array() : array( $existing_tables ) );
			}

			public function get_var( ?string $query = null, int $x = 0, int $y = 0 ): mixed {
				parent::get_var( $query, $x, $y );
				$unescaped_query = null === $query ? '' : str_replace( '\\', '', $query );

				foreach ( $this->existing_tables as $table ) {
					if ( str_contains( $unescaped_query, $table ) ) {
						return $table;
					}
				}

				return null;
			}
		};
	}
}
