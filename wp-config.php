<?php
/**
 * The base configuration for WordPress
 *
 * Local XAMPP development configuration for the AKTİF SPOR sports complex
 * graduation project. Database: akm_sports (local MariaDB/MySQL, user root,
 * no password). NOT for production use.
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'aktif spor' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', 'root' );

/** Database hostname */
if ( ! defined( 'DB_HOST' ) ) {
	// WordPress runs inside the apache-php container, where 127.0.0.1 is the
	// container itself (=> "Connection refused"). Resolve the Docker service
	// name when present; fall back to the host-mapped port otherwise.
	define( 'DB_HOST', ( gethostbyname( 'mysql-db' ) !== 'mysql-db' ) ? 'mysql-db' : '127.0.0.1' );
}

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', 'utf8mb4_unicode_ci' );

/**#@+
 * Authentication unique keys and salts.
 */
define('AUTH_KEY',         'L|8^^i)i.CEp_}|_/V9 ?1y#H^#6S.bE!]1R>/Zr%!OG.t5rr#eDs%6`5S+!;{IN');
define('SECURE_AUTH_KEY',  'FiXDd,T+2jyacu!.f$+Mg+Z]i(/fkpW-FRr?)o;|^:t+Q)7h@i&AZ(q~9o<nw8nu');
define('LOGGED_IN_KEY',    '+Ky$EC]14ay1O+iHh[|d=Pxq|z#.K_+8ITP@GGE2Q=X`F>6qC9X~0FX-*_x,<.Od');
define('NONCE_KEY',        'pvPu=NOCzfjk_}Ivg35M}Iv~RJ{rc5h{[DM&$xyt2! Bv4-},?WT8s [X:=?{6S[');
define('AUTH_SALT',        'Cc|ecVt!%vb&6k==w;6>Tmwgr]wt#^9pS^:Q6u]f-.oOlUc|$-DyG`9e..x8~ur-');
define('SECURE_AUTH_SALT', '`iq(l}D};Lsqx7U3}s7h)Z.1 =}XSESw=1LD<O|5aL~@cH7=B<k)Y.^G>WM;^|A|');
define('LOGGED_IN_SALT',   'Oivd^Z{PLL!KJLG*+y>i}_DoG;b@`c@8& |3apG$lM$g1}+5($RGob^:5t3TGvR`');
define('NONCE_SALT',       'bJ2Epo^-0}Uz`P6}X0Rv8#0J,O3Sk1|-d#%N7kj)#Ml]dUTt|j:wF;79C1tPrJ3`');

/**#@-*/

/**
 * WordPress database table prefix.
 */
$table_prefix = 'wp_';

/**
 * For developers: WordPress debugging mode.
 *
 * Local development: show notices and log them to wp-content/debug.log.
 */
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_ENVIRONMENT_TYPE', 'local' );

/* Add any custom values between this line and the "stop editing" line. */

/*
 * SMTP (Gmail) — bildirim e-posta ayarlari.
 * Not: Gmail uygulama parolasi (App Password) kullanilir; kendi hesabinizde
 * kimlik bilgilerinizi girin. Site ici bildirimler bu yapilandirmayla guvenilir.
 */
define( 'AKTIF_SPOR_SMTP_HOST', 'smtp.gmail.com' );
define( 'AKTIF_SPOR_SMTP_PORT', 587 );
define( 'AKTIF_SPOR_SMTP_USER', 'waleedomran95@gmail.com' );
define( 'AKTIF_SPOR_SMTP_PASS', 'p1Upju5wsk(mJ4BdU8' );
define( 'AKTIF_SPOR_SMTP_FROM', 'waleedomran95@gmail.com' );
define( 'AKTIF_SPOR_SMTP_FROM_NAME', 'AKTİF SPOR' );

/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
