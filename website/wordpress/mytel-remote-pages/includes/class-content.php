<?php
namespace MyTelRemotePages;

defined( 'ABSPATH' ) || exit;

/**
 * The four pages, as translatable strings. Every sentence goes through the
 * WordPress i18n functions: the Persian pages come from
 * languages/mytel-remote-pages-fa_IR.mo and can be edited in WordPress.
 *
 * Nothing here types in the state of the product. The release list comes from
 * GitHub (Releases), and the two facts only the owner knows (is the official
 * service open, are the packages signed) come from the settings.
 *
 * Each statement on the pages is taken from the project's own documents; the
 * list of sources is in website/README.md.
 */
final class Content {
	private const SYSTEMS = array( 'windows' => 'Windows', 'macos' => 'macOS', 'linux' => 'Linux', 'android' => 'Android', 'ios' => 'iOS' );

	private string $page;
	private string $language;

	/** Embedded pages start one heading level lower: the page around them owns the h1. */
	private int $offset;

	public function __construct( string $page, string $language, int $offset ) {
		$this->page     = $page;
		$this->language = $language;
		$this->offset   = $offset;
	}

	public function html(): string {
		$method = array( 'overview', 'download', 'help', 'security' );
		return in_array( $this->page, $method, true ) ? $this->{$this->page}() : '';
	}

	/* ---------------------------------------------------------------------
	 * Names, titles and descriptions. These return translated text, not HTML:
	 * the callers escape it for the place it goes (a title element, an
	 * attribute, a link label).
	 * ------------------------------------------------------------------- */

	public static function page_name( string $page ): string {
		switch ( $page ) {
			case 'download':
				return __( 'Downloads', 'mytel-remote-pages' );
			case 'help':
				return __( 'Help', 'mytel-remote-pages' );
			case 'security':
				return __( 'Security', 'mytel-remote-pages' );
			default:
				return __( 'Overview', 'mytel-remote-pages' );
		}
	}

	public static function title( string $page ): string {
		switch ( $page ) {
			case 'download':
				return __( 'Downloads | MyTel Remote', 'mytel-remote-pages' );
			case 'help':
				return __( 'Help and documentation | MyTel Remote', 'mytel-remote-pages' );
			case 'security':
				return __( 'Security | MyTel Remote', 'mytel-remote-pages' );
			default:
				return __( 'MyTel Remote: self-hosted remote desktop and remote support', 'mytel-remote-pages' );
		}
	}

	public static function description( string $page ): string {
		switch ( $page ) {
			case 'download':
				return __( 'The download center of MyTel Remote: the latest published release and its files, read from the releases of the public repository on GitHub.', 'mytel-remote-pages' );
			case 'help':
				return __( 'What self-hosting MyTel Remote needs, the installation in five steps, compatibility, frequently asked questions and where to get support.', 'mytel-remote-pages' );
			case 'security':
				return __( 'What MyTel Remote does for security, what the client connects to, what is open, and how to report a vulnerability.', 'mytel-remote-pages' );
			default:
				return __( 'MyTel Remote is a self-hosted remote desktop and remote support platform under the MyTel.one brand: your own servers, Persian and English, open source.', 'mytel-remote-pages' );
		}
	}

	/** @return array<int, array{0: string, 1: string}> Question and answer, translated and HTML-escaped. */
	public static function faq_entries(): array {
		return array(
			array(
				esc_html__( 'Is MyTel Remote free?', 'mytel-remote-pages' ),
				esc_html__( 'The source is published under the GNU Affero General Public License v3. MyTel Remote is a commercial product; pricing has not been announced yet.', 'mytel-remote-pages' ),
			),
			array(
				esc_html__( 'What is the difference between the Universal and the Official edition?', 'mytel-remote-pages' ),
				esc_html__( 'The Universal edition has no built-in server: you enter your own ID server, relay and key, and no MyTel infrastructure is involved. The Official edition is made for the official MyTel service: MyTel provides its servers and key, and nothing is entered by hand.', 'mytel-remote-pages' ),
			),
			array(
				esc_html__( 'Does the client update itself?', 'mytel-remote-pages' ),
				esc_html__( 'No. The client never checks for updates by itself. “Check for updates” in the About box opens the releases page in the browser and installs nothing.', 'mytel-remote-pages' ),
			),
			array(
				esc_html__( 'Does the client send telemetry?', 'mytel-remote-pages' ),
				esc_html__( 'No. The client has no telemetry. It reaches the ID and relay servers, the API server and, when IPv6 hole punching is enabled, public STUN servers.', 'mytel-remote-pages' ),
			),
			array(
				esc_html__( 'Can I use it with the public RustDesk servers?', 'mytel-remote-pages' ),
				esc_html__( 'No. The MyTel Remote client never contacts a RustDesk server, so it cannot fall back to them. Official RustDesk clients, on the other hand, can connect to a MyTel Remote server.', 'mytel-remote-pages' ),
			),
			array(
				esc_html__( 'Where do I report a security problem?', 'mytel-remote-pages' ),
				esc_html__( 'Not in a public issue, and not on a deployment you do not own. The security page of this site says what to include and where the private reporting channel is named.', 'mytel-remote-pages' ),
			),
		);
	}

	/* ---------------------------------------------------------------------
	 * The pages
	 * ------------------------------------------------------------------- */

	private function overview(): string {
		$parts = $this->section(
			'mr-parts',
			esc_html__( 'Three parts', 'mytel-remote-pages' ),
			$this->cards(
				array(
					array(
						'title' => esc_html__( 'The client', 'mytel-remote-pages' ),
						'body'  => esc_html__( 'Installed on every computer or phone that has to be reached. It connects to the ID and relay servers you name.', 'mytel-remote-pages' ),
					),
					array(
						'title' => esc_html__( 'The ID and relay servers', 'mytel-remote-pages' ),
						'body'  => esc_html__( 'They bring two clients together, and they carry the session when a direct connection is not possible.', 'mytel-remote-pages' ),
					),
					array(
						'title' => esc_html__( 'The web console', 'mytel-remote-pages' ),
						'body'  => esc_html__( 'The management console in the browser: devices, users, address books, logs and settings.', 'mytel-remote-pages' ),
					),
				)
			)
			. '<p>' . esc_html__( 'The servers and the console run from one container image on your server.', 'mytel-remote-pages' ) . '</p>'
		);

		return $this->hero(
			esc_html__( 'Remote desktop and remote support, on servers you control', 'mytel-remote-pages' ),
			esc_html__( 'MyTel Remote connects your support team to the computers they look after. The servers that arrange those connections run on your own infrastructure, or on the official MyTel service.', 'mytel-remote-pages' ),
			$this->status_line() . $this->service_notice() . $this->actions()
		)
		. $this->section(
			'mr-why',
			esc_html__( 'Why run the servers yourself', 'mytel-remote-pages' ),
			'<p>' . esc_html__( 'When a computer is in another office, city or country, someone still has to fix it. Remote desktop software lets a technician see that computer’s screen and work on it over the network.', 'mytel-remote-pages' ) . '</p>'
			. '<p>' . esc_html__( 'With a hosted support tool, the servers that arrange those connections belong to the provider. MyTel Remote is self-hosted: the servers belong to the organization that uses them.', 'mytel-remote-pages' ) . '</p>'
		)
		. $parts
		. $this->section(
			'mr-editions',
			esc_html__( 'Two editions of the client', 'mytel-remote-pages' ),
			$this->editions()
			. '<p>' . esc_html__( 'Neither edition contacts the public servers of RustDesk.', 'mytel-remote-pages' ) . '</p>'
		)
		. $this->section(
			'mr-built-in',
			esc_html__( 'What is built in', 'mytel-remote-pages' ),
			$this->cards(
				array(
					array(
						'title' => esc_html__( 'Self-hosted by design', 'mytel-remote-pages' ),
						'body'  => esc_html__( 'An installation works with every optional setting left empty, and never needs vendor infrastructure.', 'mytel-remote-pages' ),
					),
					array(
						'title' => esc_html__( 'Persian and English', 'mytel-remote-pages' ),
						'body'  => esc_html__( 'The web console is complete in Persian and in English. The two catalogs are checked against each other, and Persian is written right-to-left.', 'mytel-remote-pages' ),
					),
					array(
						'title' => esc_html__( 'Approval before use', 'mytel-remote-pages' ),
						'body'  => esc_html__( 'A newly registered device waits for approval before it can be used. There is no default administrator password.', 'mytel-remote-pages' ),
					),
					array(
						'title' => esc_html__( 'No telemetry, no silent updates', 'mytel-remote-pages' ),
						'body'  => esc_html__( 'The client sends no telemetry and does not update itself. “Check for updates” only opens the releases page in the browser.', 'mytel-remote-pages' ),
					),
					array(
						'title' => esc_html__( 'Open source', 'mytel-remote-pages' ),
						'body'  => esc_html__( 'The source is published under the GNU Affero General Public License v3. The source of every build is the public repository.', 'mytel-remote-pages' ),
					),
					array(
						'title' => esc_html__( 'Works with official RustDesk clients', 'mytel-remote-pages' ),
						'body'  => esc_html__( 'The server side stays compatible with the official RustDesk clients.', 'mytel-remote-pages' ),
					),
				)
			)
		)
		. $this->section(
			'mr-who',
			esc_html__( 'Who it is for', 'mytel-remote-pages' ),
			'<p>' . esc_html__( 'IT teams and support providers who have to reach computers inside a company or a customer’s network, and who want the connection servers under their own control. Installing it takes basic Linux knowledge.', 'mytel-remote-pages' ) . '</p>'
		)
		. $this->section(
			'mr-not-yet',
			esc_html__( 'What it is not yet', 'mytel-remote-pages' ),
			$this->progress_paragraph()
			. '<p>' . Html::safe( sprintf(
				/* translators: %s: Link to the list of known limitations. */
				esc_html__( 'The known limitations are listed, with their date, in the repository: %s.', 'mytel-remote-pages' ),
				Html::link( Settings::url( 'known_limitations_url' ), esc_html__( 'Known limitations', 'mytel-remote-pages' ) )
			) ) . '</p>'
			. '<p>' . esc_html__( 'The Persian interface of the client is translated, but it has not been checked on devices yet.', 'mytel-remote-pages' ) . '</p>'
		)
		. $this->section(
			'mr-next',
			esc_html__( 'Where to continue', 'mytel-remote-pages' ),
			$this->actions()
		);
	}

	private function download(): string {
		$state = Releases::get();

		$notices = $this->notice(
			'info',
			esc_html__( 'The client does not update itself', 'mytel-remote-pages' ),
			'<p>' . Html::safe( sprintf(
				/* translators: %s: Link to the releases on GitHub. */
				esc_html__( 'To get a new version, come back to this page or open the %s. “Check for updates” in the About box opens that page in the browser and installs nothing.', 'mytel-remote-pages' ),
				Html::link( Releases::releases_url(), esc_html__( 'releases page on GitHub', 'mytel-remote-pages' ) )
			) ) . '</p>'
		);
		if ( 'ok' === $state['state'] && ! Settings::flag( 'packages_signed' ) ) {
			$notices = $this->notice(
				'warning',
				esc_html__( 'The installers are not code-signed', 'mytel-remote-pages' ),
				'<p>' . esc_html__( 'Windows SmartScreen and macOS Gatekeeper show a warning when you run them. Compare the file name with the release page before you continue.', 'mytel-remote-pages' ) . '</p>'
			) . $notices;
		}
		// A pre-release is listed, but it is not the stable release the pages wait for.
		if ( Releases::PRERELEASE === Releases::stable_state() ) {
			$notices = $this->notice( 'warning', esc_html__( 'Pre-release only', 'mytel-remote-pages' ), '<p>' . $this->prerelease_text() . '</p>' ) . $notices;
		}

		return $this->hero(
			esc_html__( 'Download MyTel Remote', 'mytel-remote-pages' ),
			esc_html__( 'This page reads the releases of the public repository. When a version is published, its files appear here automatically.', 'mytel-remote-pages' )
		)
		. '<section class="mr-section" aria-labelledby="mr-latest"><div class="mr-container">' . $this->release_panel( $state ) . $notices . '</div></section>'
		. $this->section(
			'mr-editions',
			esc_html__( 'Which edition do you need?', 'mytel-remote-pages' ),
			$this->editions()
		)
		. $this->section(
			'mr-source',
			esc_html__( 'Source code', 'mytel-remote-pages' ),
			'<p>' . Html::safe( sprintf(
				/* translators: %s: Link to the repository. */
				esc_html__( 'The license requires the source of every build to be published. It is %s at the tagged commit, together with the pinned revisions of the upstream projects.', 'mytel-remote-pages' ),
				Html::link( Releases::repository_url(), esc_html__( 'this repository', 'mytel-remote-pages' ) )
			) ) . '</p>'
		);
	}

	private function help(): string {
		$stable     = Releases::stable_state();
		$something  = Releases::STABLE === $stable || Releases::PRERELEASE === $stable;
		$before_install = '';

		if ( Releases::NONE === $stable ) {
			$before_install = $this->notice(
				'neutral',
				esc_html__( 'Nothing to install yet', 'mytel-remote-pages' ),
				'<p>' . esc_html__( 'The installer and the server image have not been published. These steps only show what the installation involves.', 'mytel-remote-pages' ) . '</p>'
			);
		} elseif ( Releases::UNKNOWN === $stable ) {
			$before_install = $this->notice(
				'neutral',
				esc_html__( 'Check the download page', 'mytel-remote-pages' ),
				'<p>' . esc_html__( 'Whether an installer has been published is shown on the download page. These steps only show what the installation involves.', 'mytel-remote-pages' ) . '</p>'
			);
		} elseif ( Releases::PRERELEASE === $stable ) {
			$before_install = $this->notice( 'warning', esc_html__( 'Pre-release only', 'mytel-remote-pages' ), '<p>' . $this->prerelease_text() . '</p>' );
		}

		$guide = Html::safe( sprintf(
			/* translators: %s: Link to the installation guide. */
			esc_html__( 'The step-by-step guide is part of the documentation: %s.', 'mytel-remote-pages' ),
			Html::link( Settings::url( 'installation_guide_url' ), esc_html__( 'Installation guide', 'mytel-remote-pages' ) )
		) );

		// The guide is pointed at only once there is something to install, or
		// once that was the case: a failure of GitHub hides no link.
		$guide_link = $something ? Html::safe( sprintf(
			/* translators: %s: Link to the installation guide. */
			esc_html__( '%s: what the server needs and what the installer does, step by step.', 'mytel-remote-pages' ),
			Html::link( Settings::url( 'installation_guide_url' ), esc_html__( 'Installation guide', 'mytel-remote-pages' ) )
		) ) : '';

		$platforms = '';
		if ( Releases::NONE === $stable ) {
			$platforms = esc_html__( 'No client package has been published yet, so support for each platform is not confirmed.', 'mytel-remote-pages' );
		} elseif ( Releases::PRERELEASE === $stable ) {
			$platforms = esc_html__( 'Only a pre-release has been published, so support for each platform is not confirmed.', 'mytel-remote-pages' );
		}

		return $this->hero(
			esc_html__( 'Help and documentation', 'mytel-remote-pages' ),
			esc_html__( 'What you need to run MyTel Remote yourself, what the installation involves, which platforms are targeted, and the frequently asked questions.', 'mytel-remote-pages' )
		)
		. $this->section(
			'mr-start',
			esc_html__( 'Where to start', 'mytel-remote-pages' ),
			$this->bullets(
				array(
					Html::safe( sprintf(
						/* translators: %s: Link to the documentation. */
						esc_html__( '%s: where the documentation of the product starts.', 'mytel-remote-pages' ),
						Html::link( Settings::url( 'documentation_url' ), esc_html__( 'Documentation', 'mytel-remote-pages' ) )
					) ),
					$guide_link,
					Html::safe( sprintf(
						/* translators: %s: Link to the security policy. */
						esc_html__( '%s: how to report a vulnerability, and which versions are supported.', 'mytel-remote-pages' ),
						Html::link( Settings::url( 'security_policy_url' ), esc_html__( 'Security policy', 'mytel-remote-pages' ) )
					) ),
					Html::safe( sprintf(
						/* translators: %s: Link to the known limitations. */
						esc_html__( '%s: what the product does not do yet.', 'mytel-remote-pages' ),
						Html::link( Settings::url( 'known_limitations_url' ), esc_html__( 'Known limitations', 'mytel-remote-pages' ) )
					) ),
				)
			)
		)
		. $this->section(
			'mr-self-hosting',
			esc_html__( 'Self-hosting: what you need', 'mytel-remote-pages' ),
			$this->bullets(
				array(
					esc_html__( 'A server with Ubuntu 22.04 or 24.04, or Debian 12 or 13, on x86-64 or arm64.', 'mytel-remote-pages' ),
					esc_html__( 'Two processors, 1 GiB of memory (2 GiB with MariaDB or many simultaneous sessions) and 10 GB of free disk.', 'mytel-remote-pages' ),
					esc_html__( 'Root access. Docker is installed by the installer when it is missing.', 'mytel-remote-pages' ),
					Html::safe( sprintf(
						/* translators: 1: 80 2: 443 3: 8080 4: 21115 5: 21119 6: 21116 */
						esc_html__( 'Free network ports: TCP %1$s, %2$s, %3$s and from %4$s to %5$s, and UDP %6$s.', 'mytel-remote-pages' ),
						Html::bdi( '80' ),
						Html::bdi( '443' ),
						Html::bdi( '8080' ),
						Html::bdi( '21115' ),
						Html::bdi( '21119' ),
						Html::bdi( '21116' )
					) ),
					esc_html__( 'A domain name if you want a certificate. Without one, the console is reached by its address only.', 'mytel-remote-pages' ),
					esc_html__( 'No database server, web server or PHP of your own: the product brings everything in one container. SQLite is the default database; MariaDB or MySQL can be used instead.', 'mytel-remote-pages' ),
					esc_html__( 'No MyTel infrastructure: a self-hosted installation never needs vendor infrastructure.', 'mytel-remote-pages' ),
				)
			)
		)
		. $this->section(
			'mr-installation',
			esc_html__( 'Installation: the five steps', 'mytel-remote-pages' ),
			$before_install . '<ol class="mr-steps">'
			. '<li>' . esc_html__( 'Prepare the server: a Linux host with Docker, and a domain name if you want a certificate.', 'mytel-remote-pages' ) . '</li>'
			. '<li>' . Html::safe( sprintf(
				/* translators: %s: /opt/mytel-remote/.env */
				esc_html__( 'Run the installer. It writes the settings to %s and creates the first administrator. The generated password is shown once.', 'mytel-remote-pages' ),
				Html::code( '/opt/mytel-remote/.env' )
			) ) . '</li>'
			. '<li>' . esc_html__( 'Open the web console and sign in as that administrator.', 'mytel-remote-pages' ) . '</li>'
			. '<li>' . esc_html__( 'Install the client on the computers and phones you want to reach, and enter the ID server, the relay server and the public key of your installation.', 'mytel-remote-pages' ) . '</li>'
			. '<li>' . esc_html__( 'Approve each new device in the console before it is used.', 'mytel-remote-pages' ) . '</li>'
			. '</ol>'
			. ( $something ? '<p>' . $guide . '</p>' : '' )
		)
		. $this->section(
			'mr-client',
			esc_html__( 'Connect the client to your server', 'mytel-remote-pages' ),
			'<p>' . esc_html__( 'In the Universal edition, open the network settings of the client and enter the ID server, the relay server and the public key of your ID server. Nothing connects until these are set.', 'mytel-remote-pages' ) . '</p>'
		)
		. $this->section(
			'mr-compatibility',
			esc_html__( 'Compatibility', 'mytel-remote-pages' ),
			$this->bullets(
				array(
					esc_html__( 'The client targets Windows, macOS, Linux, Android and iOS.', 'mytel-remote-pages' ),
					$platforms,
					esc_html__( 'Official RustDesk clients can connect to a MyTel Remote server.', 'mytel-remote-pages' ),
					esc_html__( 'The MyTel Remote client does not connect to the public servers of RustDesk.', 'mytel-remote-pages' ),
					esc_html__( 'On Windows, remote printing and the virtual display are not available.', 'mytel-remote-pages' ),
					esc_html__( 'The Persian interface of the client is translated, but it has not been checked on devices yet.', 'mytel-remote-pages' ),
				)
			)
		)
		. $this->section(
			'mr-faq',
			esc_html__( 'Frequently asked questions', 'mytel-remote-pages' ),
			implode(
				'',
				array_map(
					function ( array $entry ): string {
						return $this->heading( 3, $entry[0] ) . '<p>' . $entry[1] . '</p>';
					},
					self::faq_entries()
				)
			)
		)
		. $this->section(
			'mr-support',
			esc_html__( 'Support', 'mytel-remote-pages' ),
			$this->bullets(
				array(
					Html::safe( sprintf(
						/* translators: %s: Link to the support page. */
						esc_html__( 'For questions about installation, licensing or the official service, use %s.', 'mytel-remote-pages' ),
						Html::link( Settings::url( 'support_url' ), esc_html__( 'the support page', 'mytel-remote-pages' ) )
					) ),
					Html::safe( sprintf(
						/* translators: %s: Link to the security page. */
						esc_html__( 'For a security problem, do not use a public channel. %s explains how to report it.', 'mytel-remote-pages' ),
						Html::link( Routes::link( 'security', $this->language ), esc_html__( 'The security page', 'mytel-remote-pages' ) )
					) ),
				)
			)
		);
	}

	private function security(): string {
		$stable = Releases::stable_state();

		if ( Releases::STABLE === $stable ) {
			$versions = esc_html__( 'The supported versions are listed in the security policy.', 'mytel-remote-pages' );
		} elseif ( Releases::PRERELEASE === $stable ) {
			$versions = esc_html__( 'Only a pre-release is published so far. The support policy starts with the first stable release.', 'mytel-remote-pages' );
		} elseif ( Releases::NONE === $stable ) {
			$versions = esc_html__( 'No version is published yet, so no version is supported. The support policy starts with the first stable release.', 'mytel-remote-pages' );
		} else {
			// Nothing is known right now: the policy is stated, and no claim is made about releases.
			$versions = esc_html__( 'Which versions are supported is laid down in the security policy; it starts with the first stable release.', 'mytel-remote-pages' );
		}

		$unsigned = Settings::flag( 'packages_signed' ) ? '' : $this->bullets(
			array(
				esc_html__( 'The release artifacts are not signed: no Authenticode signature, no Apple notarization, no Play Store signing. Windows, macOS and Android show a warning.', 'mytel-remote-pages' ),
			)
		);

		return $this->hero(
			esc_html__( 'Security', 'mytel-remote-pages' ),
			esc_html__( 'This page states what MyTel Remote does, what it does not do yet, and where its limits are. It describes the product; it is not a certification.', 'mytel-remote-pages' )
		)
		. $this->section(
			'mr-servers',
			esc_html__( 'Self-hosted means your servers', 'mytel-remote-pages' ),
			'<p>' . esc_html__( 'In a self-hosted installation the ID and relay servers, the API and the console run on infrastructure you operate. The installation never needs vendor infrastructure.', 'mytel-remote-pages' ) . '</p>'
			. '<p>' . esc_html__( 'The Official edition connects to the official MyTel service instead.', 'mytel-remote-pages' ) . '</p>'
		)
		. $this->section(
			'mr-client',
			esc_html__( 'What the client connects to', 'mytel-remote-pages' ),
			$this->bullets(
				array(
					esc_html__( 'The ID and relay servers: those entered in the settings (Universal edition) or those of the official service (Official edition).', 'mytel-remote-pages' ),
					esc_html__( 'The API server, to sign in and to read the address book and the device list.', 'mytel-remote-pages' ),
					esc_html__( 'Public STUN servers, but only when IPv6 hole punching is enabled and a connection is attempted, to find the device’s own IPv6 address.', 'mytel-remote-pages' ),
					esc_html__( 'The computers it connects to.', 'mytel-remote-pages' ),
				)
			)
			. '<p>' . esc_html__( 'It never contacts a RustDesk server, and it sends no telemetry.', 'mytel-remote-pages' ) . '</p>'
		)
		. $this->section(
			'mr-defaults',
			esc_html__( 'Security defaults of the console', 'mytel-remote-pages' ),
			$this->bullets(
				array(
					esc_html__( 'There is no default administrator password. The first administrator is created only from credentials given to the installer.', 'mytel-remote-pages' ),
					esc_html__( 'Passwords have at least 12 characters, with upper-case and lower-case letters and a number.', 'mytel-remote-pages' ),
					esc_html__( 'Sessions are stored in the database, so they can be revoked. Tokens issued to clients are stored hashed.', 'mytel-remote-pages' ),
					esc_html__( 'Device approval is on by default: a newly registered device waits for approval before it can be used.', 'mytel-remote-pages' ),
					esc_html__( 'Security headers are sent on every console response, and the console makes no outbound update check unless it is enabled.', 'mytel-remote-pages' ),
				)
			)
		)
		. $this->section(
			'mr-updates',
			esc_html__( 'Updates and signatures', 'mytel-remote-pages' ),
			$this->bullets(
				array(
					esc_html__( 'The client has no automatic update. “Check for updates” in the About box opens the releases page in the browser; it downloads and runs nothing.', 'mytel-remote-pages' ),
				)
			) . $unsigned
		)
		. $this->section(
			'mr-changes',
			esc_html__( 'What every change goes through', 'mytel-remote-pages' ),
			$this->bullets(
				array(
					esc_html__( 'Automated tests, formatting and static analysis run on every change.', 'mytel-remote-pages' ),
					esc_html__( 'Secrets are scanned over the history of the branch, dependencies are audited and the container image is scanned. A HIGH or CRITICAL finding with a fix fails the run.', 'mytel-remote-pages' ),
					Html::safe( sprintf(
						/* translators: %s: SHA256SUMS */
						esc_html__( 'A release gets %s, a software bill of materials and a description of the build attached to it.', 'mytel-remote-pages' ),
						Html::code( 'SHA256SUMS' )
					) ),
				)
			)
		)
		. $this->section(
			'mr-open',
			esc_html__( 'What is open', 'mytel-remote-pages' ),
			$this->bullets(
				array(
					esc_html__( 'The Content-Security-Policy is sent as report-only by default and is not enforced, apart from the directives against framing, form targets and embedded content.', 'mytel-remote-pages' ),
					esc_html__( 'The structured security review has not been carried out yet.', 'mytel-remote-pages' ),
					esc_html__( 'No real-world acceptance scenario has been run against the product, and there are no performance test results.', 'mytel-remote-pages' ),
					esc_html__( 'The console, the protocol servers and the client come from the upstream projects and keep their security properties.', 'mytel-remote-pages' ),
				)
			)
			. '<p>' . Html::safe( sprintf(
				/* translators: %s: Link to the known limitations. */
				esc_html__( 'The complete list of known limitations, with its date, is in the repository: %s.', 'mytel-remote-pages' ),
				Html::link( Settings::url( 'known_limitations_url' ), esc_html__( 'Known limitations', 'mytel-remote-pages' ) )
			) ) . '</p>'
		)
		. $this->section(
			'mr-reporting',
			esc_html__( 'Reporting a vulnerability', 'mytel-remote-pages' ),
			$this->bullets(
				array(
					esc_html__( 'Do not open a public issue for an unpatched vulnerability, and do not test it against a deployment you do not own.', 'mytel-remote-pages' ),
					esc_html__( 'Include the affected version or image digest, the steps to reproduce, and what an attacker gains.', 'mytel-remote-pages' ),
					Html::safe( sprintf(
						/* translators: %s: Link to the security policy. */
						esc_html__( 'Read %s for the private reporting channel.', 'mytel-remote-pages' ),
						Html::link( Settings::url( 'security_policy_url' ), esc_html__( 'the security policy of the repository', 'mytel-remote-pages' ) )
					) ),
					$versions,
				)
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Pieces that depend on data
	 * ------------------------------------------------------------------- */

	/** The sentence that goes with a pre-release, on the download page and on the help page. */
	private function prerelease_text(): string {
		return esc_html__( 'Only a pre-release has been published so far. Until the first stable release is published, MyTel Remote should not be used in production.', 'mytel-remote-pages' );
	}

	/**
	 * The first paragraph of "What it is not yet". The caution for production
	 * stays until a release that is not a pre-release has been seen, also
	 * while nothing is known (no answer yet, or GitHub did not answer), so
	 * that a failure of GitHub never removes a warning from the page.
	 * "There is nothing to install" is said only while GitHub reports no
	 * release at all.
	 */
	private function progress_paragraph(): string {
		$stable = Releases::stable_state();
		if ( Releases::STABLE === $stable ) {
			return '';
		}
		if ( Releases::NONE === $stable ) {
			return '<p>' . esc_html__( 'MyTel Remote is work in progress toward version 1.0.0. Until the first stable release is published there is nothing to install, and it should not be used in production.', 'mytel-remote-pages' ) . '</p>';
		}
		return '<p>' . esc_html__( 'MyTel Remote is work in progress toward version 1.0.0. Until the first stable release is published, it should not be used in production.', 'mytel-remote-pages' ) . '</p>';
	}

	/** One line on the overview: the latest release, or where it is listed. */
	private function status_line(): string {
		$cached = Releases::cached();
		$stable = Releases::stable_state();

		if ( null !== $cached && 'ok' === $cached['state'] && is_array( $cached['release'] ) ) {
			$tag  = '<bdi dir="ltr">' . esc_html( (string) ( $cached['release']['tag'] ?? '' ) ) . '</bdi>';
			$text = sprintf(
				/* translators: %s: Link to the download page with the version tag. */
				esc_html__( 'Latest release: %s', 'mytel-remote-pages' ),
				'<a href="' . esc_url( Routes::link( 'download', $this->language ) ) . '">' . $tag . '</a>'
			);
		} elseif ( Releases::NONE === $stable ) {
			$text = esc_html__( 'No version has been published yet.', 'mytel-remote-pages' );
		} else {
			$text = esc_html__( 'Downloads and release notes are on the download page.', 'mytel-remote-pages' );
		}

		return '<p class="mr-status' . ( Releases::STABLE === $stable ? ' mr-status--ok' : '' ) . '">' . Html::safe( $text ) . '</p>';
	}

	/** Whether the official service is open is a fact only the owner knows; the setting says it. */
	private function service_notice(): string {
		if ( Settings::flag( 'official_service_live' ) ) {
			return $this->notice(
				'info',
				esc_html__( 'The official service is open', 'mytel-remote-pages' ),
				'<p>' . Html::safe( sprintf(
					/* translators: %s: Link to the official service. */
					esc_html__( 'It runs at %s.', 'mytel-remote-pages' ),
					Html::link( Settings::url( 'official_service_url' ), esc_html( (string) wp_parse_url( Settings::url( 'official_service_url' ), PHP_URL_HOST ) ) )
				) ) . '</p>'
			);
		}
		return $this->notice(
			'neutral',
			esc_html__( 'The official service is not open yet', 'mytel-remote-pages' ),
			'<p>' . Html::safe( sprintf(
				/* translators: %s: Address of the official service. */
				esc_html__( 'Its address is %s. A self-hosted installation does not depend on it.', 'mytel-remote-pages' ),
				Html::code( (string) wp_parse_url( Settings::url( 'official_service_url' ), PHP_URL_HOST ) )
			) ) . '</p>'
		);
	}

	/** @param array{state: string, release: ?array} $state The state of the releases. */
	private function release_panel( array $state ): string {
		$github = Html::link( Releases::releases_url(), esc_html__( 'Releases on GitHub', 'mytel-remote-pages' ) );
		$panel  = '<div class="mr-release">';

		switch ( $state['state'] ) {
			case 'ok':
				$panel .= $this->latest_release( (array) $state['release'] );
				break;

			case 'rate_limited':
				$panel .= $this->heading(
					2,
					esc_html__( 'GitHub is limiting the requests of this website right now', 'mytel-remote-pages' ),
					'mr-latest'
				)
				. '<p>' . esc_html__( 'The list of releases could not be loaded for that reason. It is refreshed automatically; the releases page on GitHub is always current.', 'mytel-remote-pages' ) . '</p>'
				. '<p>' . $github . '</p>';
				break;

			case 'not_found':
				$panel .= $this->heading( 2, esc_html__( 'No public releases were found', 'mytel-remote-pages' ), 'mr-latest' )
				. '<p>' . esc_html__( 'For the repository that is set for this page, GitHub reports no public releases.', 'mytel-remote-pages' ) . '</p>';
				if ( current_user_can( Settings::CAPABILITY ) ) {
					$panel .= '<p class="mr-meta">' . esc_html__( 'Administrators: check the repository name under Settings > MyTel Remote.', 'mytel-remote-pages' ) . '</p>';
				}
				break;

			case 'empty':
				$panel .= $this->heading( 2, esc_html__( 'No release has been published yet', 'mytel-remote-pages' ), 'mr-latest' )
				. '<p>' . esc_html__( 'MyTel Remote is being prepared for its first stable release, so there is nothing to download yet. When a release appears on GitHub, its files are listed here by platform.', 'mytel-remote-pages' ) . '</p>'
				. '<p>' . $github . '</p>';
				break;

			default:
				$panel .= $this->heading( 2, esc_html__( 'The list of releases could not be loaded', 'mytel-remote-pages' ), 'mr-latest' )
				. '<p>' . esc_html__( 'This is usually temporary. Try again in a few minutes, or open the releases page on GitHub.', 'mytel-remote-pages' ) . '</p>'
				. '<p>' . $github . '</p>';
		}

		return $panel . '</div>';
	}

	/** @param array<string, mixed> $release The normalized release. */
	private function latest_release( array $release ): string {
		$head = $this->heading( 2, esc_html__( 'Latest release', 'mytel-remote-pages' ), 'mr-latest' )
			. '<span class="mr-release__tag">' . Html::bdi( (string) $release['tag'] ) . '</span>';
		if ( $release['prerelease'] ) {
			$head .= ' <span class="mr-tag mr-tag--warning">' . esc_html__( 'Pre-release', 'mytel-remote-pages' ) . '</span>';
		}

		$meta = array();
		if ( '' !== $release['published'] ) {
			$meta[] = sprintf(
				/* translators: %s: Date. */
				esc_html__( 'Published on %s', 'mytel-remote-pages' ),
				esc_html( Format::date( (int) strtotime( (string) $release['published'] ), $this->language ) )
			);
		}
		$meta[] = Html::link( (string) $release['url'], esc_html__( 'Release notes on GitHub', 'mytel-remote-pages' ) );

		$groups   = '';
		$checksum = '';
		foreach ( Releases::PLATFORMS as $platform ) {
			$files = '';
			foreach ( (array) $release['assets'] as $asset ) {
				if ( 'sha256sums' === strtolower( (string) $asset['name'] ) ) {
					$checksum = '<p>' . Html::safe( sprintf(
						/* translators: %s: SHA256SUMS */
						esc_html__( 'Checksums: the file %s on the release page lists the SHA-256 digest of each file.', 'mytel-remote-pages' ),
						Html::code( 'SHA256SUMS' )
					) ) . '</p>';
				}
				if ( $platform !== $asset['platform'] ) {
					continue;
				}
				$size   = $asset['size'] > 0 ? '<span class="mr-file__size">' . Format::size( (int) $asset['size'], $this->language ) . '</span>' : '';
				$signed = $asset['unsigned'] ? '<span class="mr-tag mr-tag--warning">' . esc_html__( 'Not code-signed', 'mytel-remote-pages' ) . '</span>' : '';
				$files .= '<li><a class="mr-file" href="' . esc_url( (string) $asset['url'], array( 'https' ) ) . '"><span class="mr-file__name">'
					. esc_html( (string) $asset['name'] ) . '</span>' . $size . $signed . '</a></li>';
			}
			if ( '' === $files ) {
				continue;
			}
			$label  = 'other' === $platform ? esc_html__( 'Other files', 'mytel-remote-pages' ) : esc_html( self::SYSTEMS[ $platform ] );
			$groups .= '<div class="mr-files__group">' . $this->heading( 3, $label ) . '<ul>' . $files . '</ul></div>';
		}

		if ( '' === $groups ) {
			$groups = '<p>' . esc_html__( 'This release has no downloadable files yet.', 'mytel-remote-pages' ) . '</p>';
		} else {
			$groups = '<div class="mr-files">' . $groups . '</div>';
		}

		return '<div class="mr-release__head">' . $head . '</div>'
			. '<p class="mr-meta">' . implode( ' · ', $meta ) . '</p>'
			. $groups . $checksum
			. '<p>' . Html::link( Releases::releases_url(), esc_html__( 'All releases on GitHub', 'mytel-remote-pages' ) ) . '</p>';
	}

	/* ---------------------------------------------------------------------
	 * Reusable pieces
	 * ------------------------------------------------------------------- */

	private function editions(): string {
		return $this->cards(
			array(
				array(
					'label' => esc_html__( 'Universal edition', 'mytel-remote-pages' ),
					'title' => esc_html__( 'Your own servers', 'mytel-remote-pages' ),
					'body'  => esc_html__( 'No built-in server. You enter the address of your own ID server, relay and key. No MyTel infrastructure is involved.', 'mytel-remote-pages' ),
				),
				array(
					'label' => esc_html__( 'Official edition', 'mytel-remote-pages' ),
					'title' => esc_html__( 'The MyTel service', 'mytel-remote-pages' ),
					'body'  => esc_html__( 'Made for the official MyTel service: MyTel provides the servers and the key, and nothing is entered by hand.', 'mytel-remote-pages' ),
				),
			)
		);
	}

	private function actions(): string {
		return '<div class="mr-actions">'
			. '<a class="mr-btn mr-btn--primary" href="' . esc_url( Routes::link( 'download', $this->language ) ) . '">' . esc_html__( 'Downloads', 'mytel-remote-pages' ) . '</a>'
			. '<a class="mr-btn mr-btn--secondary" href="' . esc_url( Routes::link( 'help', $this->language ) ) . '">' . esc_html__( 'Help and documentation', 'mytel-remote-pages' ) . '</a>'
			. '</div>';
	}

	/** @param string $title Already-safe HTML. */
	private function hero( string $title, string $lede, string $extra = '' ): string {
		$mark = 'overview' === $this->page ? '<div class="mr-hero__mark">' . Html::svg( 'mytel-remote-mark.svg', true ) . '</div>' : '';
		return '<div class="mr-hero"><div class="mr-container mr-hero__inner"><div class="mr-hero__body">'
			. $this->heading( 1, $title ) . '<p class="mr-lede">' . $lede . '</p>' . $extra
			. '</div>' . $mark . '</div></div>';
	}

	/** @param string $inner Already-safe HTML. */
	private function section( string $id, string $title, string $inner ): string {
		$heading = '' === $title ? '' : $this->heading( 2, $title, $id );
		$label   = '' === $title ? '' : ' aria-labelledby="' . esc_attr( $id ) . '"';
		return '<section class="mr-section"' . $label . '><div class="mr-container">' . $heading . $inner . '</div></section>';
	}

	/** @param string $title  Already-safe HTML. @param string $body Already-safe HTML. */
	private function notice( string $kind, string $title, string $body ): string {
		return '<div class="mr-notice mr-notice--' . esc_attr( $kind ) . '"><strong class="mr-notice__title">' . $title . '</strong>' . $body . '</div>';
	}

	/** @param array<int, array{title: string, body: string, label?: string}> $cards Already-safe HTML. */
	private function cards( array $cards ): string {
		$out = '<div class="mr-grid">';
		foreach ( $cards as $card ) {
			$out .= '<article class="mr-card">'
				. ( isset( $card['label'] ) ? '<p class="mr-card__label">' . $card['label'] . '</p>' : '' )
				. $this->heading( 3, $card['title'] )
				. '<p>' . $card['body'] . '</p></article>';
		}
		return $out . '</div>';
	}

	/** A bullet list. Empty items are skipped, so callers can leave out what does not apply. */
	private function bullets( array $items ): string {
		return '<ul class="mr-list">' . implode( '', array_map( static function ( string $item ): string {
			return '' === $item ? '' : '<li>' . $item . '</li>';
		}, $items ) ) . '</ul>';
	}

	/** @param string $text Already-safe HTML. */
	private function heading( int $level, string $text, string $id = '' ): string {
		$tag = 'h' . ( $level + $this->offset );
		return '<' . $tag . ( '' === $id ? '' : ' id="' . esc_attr( $id ) . '"' ) . '>' . $text . '</' . $tag . '>';
	}
}
