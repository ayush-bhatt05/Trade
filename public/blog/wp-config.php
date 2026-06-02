<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'trade_db_wp' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', 'Root123' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         'pW(&sqV#~:0g_]M*B<Z>^o%mk.*9I8yA)tuS4T|x|R,l5yNH$<x>,sX >C$G!o&!' );
define( 'SECURE_AUTH_KEY',  'CzvrUh0dk?t&I/6R75%6Y)u4*NUOZSkYZ,Aci8|3J2Q_._vPjf9$/C8p4q}i;+Pd' );
define( 'LOGGED_IN_KEY',    'JEs#|IHtOO= 3cf+m>s&lJv=X}2E|atXT2.wUJ.Q[B,[N=sVir(G>zz76Z_e|e6~' );
define( 'NONCE_KEY',        'Ve0G[j%NheDq?Q&].N0(mBa%0F{T>bMyijEv$R?WUDmRX7LqNx@wUqwuf Ut!>U7' );
define( 'AUTH_SALT',        'V)z{^Ge):*SW(y/K#XpC^+F}O|,6;qZS[gPE(*b}S<.E{...s/q>5DN6fp$q? <{' );
define( 'SECURE_AUTH_SALT', '7CA2.*Av$~{*epCb_+Z*q2PK[ja4Nq7kDi/TT|!v#+eY3{K?}Ex~Tb/ae>B5<t(z' );
define( 'LOGGED_IN_SALT',   '@Rqxf .g-5~vOlxYwk|ah/Eb3,Xc]Z>}}GK&SGL;ws-LYU@>,II;*J6[i`:FB~ju' );
define( 'NONCE_SALT',       'hI=fXS0f(IU3z(*Cf}%5u}r4$PC94$Iq:-5(gN$[NfNZmM$_s}v@^-6nX=TCLN[R' );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wp_';

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', false );

/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
