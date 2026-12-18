<?php
// Copy this file to config/secrets.php and fill in the values for your environment.
// config/secrets.php is git-ignored: never commit real credentials.
//
// On production keep the real file outside the web root and point to it with the
// DRE_SECRETS_FILE environment variable, or place it one level above the web root
// as dre-homes-secrets.php. See config/load.php for the lookup order.
return [
	'base_url'     => 'http://localhost/dre_homes_new/',
	'base_url_img' => 'http://localhost/dre_homes_new/admin_nsrdwsc/assets/media/',

	'db' => [
		'host' => 'localhost',
		'user' => 'DB_USER',
		'pass' => 'DB_PASSWORD',
		'name' => 'DB_NAME',
	],

	// IPs of reverse proxies in front of this server (for example a CDN).
	// Leave empty on plain shared hosting: the visitor IP is then REMOTE_ADDR.
	'trusted_proxies' => [],

	// Exchange-rate API, called from PHP only.
	'exchange_rate_api_key' => '',

	// AI providers (used from the AI phases onwards). Server side only.
	'anthropic_api_key' => '',
	// Chatbot on/off. Keep false on production until the security checklist is done.
	'ai_chat_enabled' => false,
	// Where chat leads are emailed. Empty = saved to the enquiry table only.
	'ai_lead_notify_email' => '',

	// SMTP account the AI chat's lead emails are sent through. Empty smtp_host = PHP's mail() is used,
	// which works on the live server but not on a local Mac. For Gmail: smtp.gmail.com, port 587,
	// your Gmail address as user and from, and an App Password (Google account > Security > App passwords).
	'smtp_host' => '',
	'smtp_port' => 587,
	'smtp_user' => '',
	'smtp_pass' => '',
	'smtp_from' => '',

	'gemini_api_key'    => '',
	'voyage_api_key'    => '',

	// Shared secret for run-audio-web.php / warm-audio-web.php (browser-triggerable TTS warmers).
	// Set this to a long random string; anyone who knows it can trigger those scripts.
	'audio_warm_key' => '',

	// GenieMap (geniemap.net) partner API key, for the admin's "Import from GenieMap" page.
	'geniemap_api_token' => '',

	// Mobile app database (admin_nsrdwsc/push-app)
	'app_db' => [
		'host' => 'localhost',
		'user' => 'APP_DB_USER',
		'pass' => 'APP_DB_PASSWORD',
		'name' => 'APP_DB_NAME',
	],

	// Google Instant Indexing (Admin > Settings > Instant Indexing). Absolute path to the
	// Google Cloud service account JSON key, kept outside the web root — see
	// admin_nsrdwsc/instant-indexing.php for setup instructions. Empty = feature disabled.
	'google_indexing' => [
		'service_account_file' => '',
		'domain' => 'drehomes.com',
		// Search Console property the "already indexed?" dot checks (URL Inspection API).
		// Same service account, added in Search Console > Settings > Users and permissions
		// with at least Restricted (read-only) access. Use 'sc-domain:drehomes.com' for a
		// Domain property, or 'https://drehomes.com/' for a URL-prefix property — must match
		// exactly what Search Console shows for that property.
		'search_console_site' => 'sc-domain:drehomes.com',
	],
];
